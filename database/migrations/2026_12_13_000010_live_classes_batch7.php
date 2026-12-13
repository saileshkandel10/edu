<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Batch 7 — live classes: platform/cancel reason/recording toggle on
 * live_classes, plus attendance and reminder-tracking tables.
 * Meeting/recording links stay private (never public, never seeded).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_classes', function (Blueprint $table) {
            // zoom | google_meet | other; null = auto-detect from meeting_link.
            $table->string('platform', 20)->nullable()->after('duration_minutes');
            $table->text('cancel_reason')->nullable()->after('status');
            // Recording only shown to enrolled students when toggled on.
            $table->boolean('recording_available')->default(false)->after('recording_url');
        });

        // Default lesson length: 60 minutes where the academy left it blank.
        DB::table('live_classes')->whereNull('duration_minutes')
            ->update(['duration_minutes' => 60]);

        Schema::create('class_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('joined_at');
            $table->timestamps();
            $table->unique(['live_class_id', 'user_id']);
        });

        Schema::create('live_class_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('sent_at');
            $table->timestamps();
            $table->unique(['live_class_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_class_reminders');
        Schema::dropIfExists('class_attendance');
        Schema::table('live_classes', function (Blueprint $table) {
            $table->dropColumn(['platform', 'cancel_reason', 'recording_available']);
        });
    }
};
