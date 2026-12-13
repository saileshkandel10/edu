<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Order;
use App\Models\Program;
use App\Models\Setting;
use App\Models\User;
use App\Services\Payments\EsewaService;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Batch 5: Nepal payments (eSewa ePay v2, Khalti ePayment, manual). */
class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    private function student(): User
    {
        return User::factory()->create([
            'role' => 'student',
            'phone' => '9812345678',
            'program_id' => Program::where('slug', 'mbs')->firstOrFail()->id,
            'semester_number' => 2,
            'university' => 'Tribhuvan University',
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function pricedCourse(float $price = 1000): Course
    {
        return Course::factory()->create(['price' => $price, 'discount_price' => null, 'status' => 'published']);
    }

    private function configureEsewa(): void
    {
        config([
            'payments.esewa.env' => 'sandbox',
            'payments.esewa.product_code' => 'EPAYTEST',
            'payments.esewa.secret_key' => '8gBm/:&EnhH.1/q', // public sandbox secret from eSewa docs
        ]);
    }

    private function configureKhalti(): void
    {
        config([
            'payments.khalti.env' => 'sandbox',
            'payments.khalti.secret_key' => 'test-secret-key',
        ]);
    }

    private function configureManual(): void
    {
        Setting::set('manual_bank_name', 'Test Bank', 'payments');
        Setting::set('manual_account_name', 'Aarem Academy', 'payments');
        Setting::set('manual_account_number', '0123456789', 'payments');
    }

    public function test_coupon_math_and_validation(): void
    {
        $course = $this->pricedCourse(1000);
        $percent = Coupon::factory()->create(['code' => 'P10', 'type' => 'percent', 'value' => 10]);
        $fixed = Coupon::factory()->create(['code' => 'F250', 'type' => 'fixed', 'value' => 250]);
        $this->assertSame(100.0, $percent->discountFor(1000));
        $this->assertSame(250.0, $fixed->discountFor(1000));
        $this->assertSame(200.0, $fixed->discountFor(200)); // capped at amount

        $expired = Coupon::factory()->create(['code' => 'OLD', 'expires_at' => now()->subDay()]);
        $this->assertStringContainsString('expired', $expired->validationError($course));

        $exhausted = Coupon::factory()->create(['code' => 'FULL', 'max_uses' => 1, 'used_count' => 1]);
        $this->assertStringContainsString('usage limit', $exhausted->validationError($course));

        $other = $this->pricedCourse(500);
        $restricted = Coupon::factory()->create(['code' => 'ONE', 'course_id' => $other->id]);
        $this->assertStringContainsString('does not apply', $restricted->validationError($course));
        $this->assertNull($percent->validationError($course));
    }

    public function test_checkout_blocked_for_unpriced_course_and_free_course_instant(): void
    {
        $student = $this->student();
        $unpriced = Course::factory()->create(['price' => null, 'discount_price' => null, 'status' => 'published']);

        $this->actingAs($student)->get(route('checkout.show', $unpriced))
            ->assertRedirect(route('enrol.create', $unpriced));
        $this->actingAs($student)->post(route('checkout.store', $unpriced), ['payment_method' => 'manual'])
            ->assertRedirect(route('enrol.create', $unpriced));
        $this->assertDatabaseCount('orders', 0);

        $free = $this->pricedCourse(0);
        $this->actingAs($student)->post(route('enrol.store', $free))
            ->assertRedirect(route('my-courses'));
        $this->assertDatabaseHas('enrolments', [
            'user_id' => $student->id, 'course_id' => $free->id, 'status' => 'approved',
        ]);
    }

    public function test_checkout_not_configured_state_and_manual_order_with_coupon(): void
    {
        $student = $this->student();
        $course = $this->pricedCourse(1000);

        // Nothing configured: honest state, no order created.
        $this->actingAs($student)->get(route('checkout.show', $course))
            ->assertOk()->assertSee('Online payment is not configured yet');
        $this->actingAs($student)->post(route('checkout.store', $course), ['payment_method' => 'esewa'])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);

        $this->configureManual();
        Coupon::factory()->create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10]);

        $response = $this->actingAs($student)->post(route('checkout.store', $course), [
            'payment_method' => 'manual', 'coupon_code' => 'save10',
        ]);
        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame('1000.00', (string) $order->amount);
        $this->assertSame('100.00', (string) $order->discount);
        $this->assertSame('900.00', (string) $order->total);
        $this->assertSame('pending', $order->status);
        $this->assertMatchesRegularExpression('/^AAR-\d{8}-[A-Z0-9]{6}$/', $order->order_number);
        // Coupon usage only counted once paid.
        $this->assertSame(0, Coupon::where('code', 'SAVE10')->value('used_count'));
    }

    public function test_esewa_signature_form_and_callback_verification_idempotent(): void
    {
        $this->configureEsewa();
        $student = $this->student();
        $course = $this->pricedCourse(1100);
        Coupon::factory()->create(['code' => 'E10', 'type' => 'percent', 'value' => 10]);

        $response = $this->actingAs($student)->post(route('checkout.store', $course), [
            'payment_method' => 'esewa', 'coupon_code' => 'E10',
        ]);
        $order = Order::firstOrFail();
        $response->assertOk()->assertSee('rc-epay.esewa.com.np/api/epay/main/v2/form', false)
            ->assertSee('name="signed_field_names" value="total_amount,transaction_uuid,product_code"', false);

        // Signature is HMAC-SHA256 over the exact signed string.
        $fields = app(EsewaService::class)->formFields($order);
        $expected = base64_encode(hash_hmac('sha256',
            'total_amount=990.00,transaction_uuid='.$order->order_number.',product_code=EPAYTEST',
            '8gBm/:&EnhH.1/q', true));
        $this->assertSame($expected, $fields['signature']);

        // Build a signed success callback + fake the status-check API.
        $payload = [
            'transaction_code' => '000AWEO',
            'status' => 'COMPLETE',
            'total_amount' => '990.0',
            'transaction_uuid' => $order->order_number,
            'product_code' => 'EPAYTEST',
            'signed_field_names' => 'transaction_code,status,total_amount,transaction_uuid,product_code,signed_field_names',
        ];
        $payload['signature'] = app(EsewaService::class)->sign($payload,
            explode(',', $payload['signed_field_names']));
        $data = base64_encode(json_encode($payload));

        Http::fake(['rc.esewa.com.np/*' => Http::response([
            'product_code' => 'EPAYTEST',
            'transaction_uuid' => $order->order_number,
            'total_amount' => 990.0,
            'status' => 'COMPLETE',
            'ref_id' => '000AWEO',
        ])]);

        $this->get(route('payments.esewa.success', ['data' => $data]))
            ->assertRedirect(route('orders.show', $order));
        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertDatabaseHas('enrolments', [
            'user_id' => $student->id, 'course_id' => $course->id, 'status' => 'approved',
        ]);
        $this->assertSame(1, Coupon::where('code', 'E10')->value('used_count'));

        // Replayed callback: no double coupon count / double enrolment.
        $this->get(route('payments.esewa.success', ['data' => $data]))
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame(1, Coupon::where('code', 'E10')->value('used_count'));
        $this->assertSame(1, Enrolment::where('user_id', $student->id)->where('course_id', $course->id)->count());
    }

    public function test_esewa_bad_signature_and_status_mismatch_do_not_pay(): void
    {
        $this->configureEsewa();
        $student = $this->student();
        $course = $this->pricedCourse(500);
        $this->actingAs($student)->post(route('checkout.store', $course), ['payment_method' => 'esewa']);
        $order = Order::firstOrFail();

        $forged = base64_encode(json_encode([
            'transaction_code' => 'X', 'status' => 'COMPLETE', 'total_amount' => '500.0',
            'transaction_uuid' => $order->order_number, 'product_code' => 'EPAYTEST',
            'signed_field_names' => 'transaction_code,status,total_amount,transaction_uuid,product_code,signed_field_names',
            'signature' => 'forged',
        ]));
        $this->get(route('payments.esewa.success', ['data' => $forged]));
        $this->assertSame('pending', $order->fresh()->status);

        // Valid signature but status API says not complete.
        $payload = [
            'transaction_code' => 'X', 'status' => 'COMPLETE', 'total_amount' => '500.0',
            'transaction_uuid' => $order->order_number, 'product_code' => 'EPAYTEST',
            'signed_field_names' => 'transaction_code,status,total_amount,transaction_uuid,product_code,signed_field_names',
        ];
        $payload['signature'] = app(EsewaService::class)->sign($payload, explode(',', $payload['signed_field_names']));
        Http::fake(['rc.esewa.com.np/*' => Http::response([
            'product_code' => 'EPAYTEST', 'transaction_uuid' => $order->order_number,
            'total_amount' => 500.0, 'status' => 'PENDING', 'ref_id' => null,
        ])]);
        $this->get(route('payments.esewa.success', ['data' => base64_encode(json_encode($payload))]));
        $this->assertSame('failed', $order->fresh()->status);
        $this->assertDatabaseMissing('enrolments', ['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'approved']);
    }

    public function test_khalti_initiate_lookup_and_idempotent_return(): void
    {
        $this->configureKhalti();
        $student = $this->student();
        $course = $this->pricedCourse(1500);

        Http::fake([
            'dev.khalti.com/api/v2/epayment/initiate/' => Http::response([
                'pidx' => 'testpidx123',
                'payment_url' => 'https://test-pay.khalti.com/?pidx=testpidx123',
                'expires_in' => 1800,
            ]),
            'dev.khalti.com/api/v2/epayment/lookup/' => Http::response([
                'pidx' => 'testpidx123', 'total_amount' => 150000,
                'status' => 'Completed', 'transaction_id' => 'txn123',
                'fee' => 0, 'refunded' => false,
            ]),
        ]);

        $this->actingAs($student)->post(route('checkout.store', $course), ['payment_method' => 'khalti'])
            ->assertRedirect('https://test-pay.khalti.com/?pidx=testpidx123');

        $order = Order::firstOrFail();
        $this->assertSame('testpidx123', $order->gateway_ref);
        // Amount sent in paisa.
        Http::assertSent(fn ($request) => str_contains($request->url(), 'epayment/initiate')
            && $request['amount'] === 150000
            && $request['purchase_order_id'] === $order->order_number
            && $request->hasHeader('Authorization', 'Key test-secret-key'));

        $this->get(route('payments.khalti.return', [
            'pidx' => 'testpidx123', 'status' => 'Completed',
            'purchase_order_id' => $order->order_number,
        ]))->assertRedirect(route('orders.show', $order));

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertDatabaseHas('enrolments', [
            'user_id' => $student->id, 'course_id' => $course->id, 'status' => 'approved',
        ]);

        // Replay is harmless.
        $this->get(route('payments.khalti.return', ['pidx' => 'testpidx123']));
        $this->assertSame(1, Enrolment::where('user_id', $student->id)->count());
    }

    public function test_khalti_lookup_amount_mismatch_does_not_pay(): void
    {
        $this->configureKhalti();
        $student = $this->student();
        $course = $this->pricedCourse(1500);
        $order = Order::factory()->create([
            'user_id' => $student->id, 'course_id' => $course->id,
            'amount' => 1500, 'total' => 1500, 'payment_method' => 'khalti',
            'gateway_ref' => 'pidx999',
        ]);

        Http::fake(['dev.khalti.com/*' => Http::response([
            'pidx' => 'pidx999', 'total_amount' => 1000, 'status' => 'Completed',
            'transaction_id' => 'x', 'fee' => 0, 'refunded' => false,
        ])]);

        $this->get(route('payments.khalti.return', ['pidx' => 'pidx999', 'status' => 'Completed']));
        $this->assertNotSame('paid', $order->fresh()->status);
    }

    public function test_manual_receipt_upload_admin_approve_and_reject(): void
    {
        Storage::fake('local');
        $this->configureManual();
        $student = $this->student();
        $admin = $this->admin();
        $course = $this->pricedCourse(2000);

        $this->actingAs($student)->post(route('checkout.store', $course), ['payment_method' => 'manual']);
        $order = Order::firstOrFail();

        $this->actingAs($student)->post(route('orders.receipt.upload', $order), [
            'receipt' => UploadedFile::fake()->create('receipt.jpg', 100, 'image/jpeg'),
        ])->assertSessionHas('success');
        $order->refresh();
        $this->assertSame('pending_verification', $order->status);
        Storage::disk('local')->assertExists($order->receipt_path);

        // Admin sees the queue and approves -> paid + enrolment approved.
        $this->actingAs($admin)->get(route('admin.orders.index', ['status' => 'pending_verification']))
            ->assertOk()->assertSee($order->order_number);
        $this->actingAs($admin)->patch(route('admin.orders.verify', $order), [
            'decision' => 'approve', 'note' => 'Verified in bank statement.',
        ])->assertSessionHas('success');
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertDatabaseHas('enrolments', [
            'user_id' => $student->id, 'course_id' => $course->id, 'status' => 'approved',
        ]);

        // Reject path on a second order.
        $course2 = $this->pricedCourse(700);
        $this->actingAs($student)->post(route('checkout.store', $course2), ['payment_method' => 'manual']);
        $order2 = Order::latest('id')->firstOrFail();
        $this->actingAs($student)->post(route('orders.receipt.upload', $order2), [
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ]);
        $this->actingAs($admin)->patch(route('admin.orders.verify', $order2), [
            'decision' => 'reject', 'note' => 'Amount does not match.',
        ]);
        $this->assertSame('failed', $order2->fresh()->status);
        $this->assertSame('Amount does not match.', $order2->fresh()->note);
    }

    public function test_order_authorization_and_admin_refund_record(): void
    {
        Storage::fake('local');
        $owner = $this->student();
        $other = $this->student();
        $admin = $this->admin();
        $course = $this->pricedCourse(1000);
        $order = Order::factory()->paid()->create([
            'user_id' => $owner->id, 'course_id' => $course->id,
            'receipt_path' => 'receipts/'.$owner->id.'/r.jpg',
        ]);
        Storage::disk('local')->put($order->receipt_path, 'fake');

        $this->actingAs($other)->get(route('orders.show', $order))->assertForbidden();
        $this->actingAs($other)->get(route('orders.invoice', $order))->assertForbidden();
        $this->actingAs($other)->get(route('orders.receipt', $order))->assertForbidden();
        $this->actingAs($owner)->get(route('orders.invoice', $order))->assertOk()->assertSee($order->order_number);
        $this->actingAs($admin)->get(route('orders.receipt', $order))->assertOk();

        // Students cannot use admin order actions.
        $this->actingAs($owner)->patch(route('admin.orders.refund', $order), ['note' => 'x'])->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.orders.refund', $order), [
            'note' => 'Refunded via eSewa merchant support, ref 123.',
        ])->assertSessionHas('success');
        $order->refresh();
        $this->assertSame('refunded', $order->status);
        $this->assertFalse($order->meta['refund_via_gateway_api']);
    }

    public function test_paid_unlock_shows_on_dashboard_and_history(): void
    {
        $this->configureManual();
        $student = $this->student();
        $course = $this->pricedCourse(1000);
        $order = Order::factory()->paid()->create([
            'user_id' => $student->id, 'course_id' => $course->id,
        ]);
        Enrolment::factory()->approved()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($student)->get('/dashboard')->assertOk()
            ->assertSee('✓ Paid')->assertSee('Invoice');
        $this->actingAs($student)->get('/my-courses')->assertOk()->assertSee('✓ Paid');
        $this->actingAs($student)->get(route('orders.index'))->assertOk()->assertSee($order->order_number);
        $this->get('/refund-policy')->assertOk()->assertSee('Refund Policy')->assertSee('Draft');
    }

    public function test_admin_coupon_crud_and_dashboard_revenue(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.coupons.store'), [
            'code' => 'welcome20', 'type' => 'percent', 'value' => 20, 'active' => 1,
        ])->assertRedirect(route('admin.coupons.index'));
        $this->assertDatabaseHas('coupons', ['code' => 'WELCOME20', 'value' => 20]);

        $coupon = Coupon::firstOrFail();
        $this->actingAs($admin)->put(route('admin.coupons.update', $coupon), [
            'code' => 'WELCOME20', 'type' => 'percent', 'value' => 25,
        ]);
        $this->assertSame('25.00', (string) $coupon->fresh()->value);
        $this->assertFalse($coupon->fresh()->active);

        Order::factory()->paid()->create(['total' => 5000, 'amount' => 5000]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Revenue today')->assertSee('NPR 5,000');
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk()
            ->assertSee('Payment configuration status')->assertSee('not configured');
    }
}
