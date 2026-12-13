<?php

namespace App\Console\Commands;

use App\Models\LiveClass;
use App\Models\LiveClassReminder as ReminderRecord;
use App\Notifications\LiveClassReminder;
use App\Support\StudentProfile;
use Illuminate\Console\Command;

/**
 * Sends one reminder email per eligible student for scheduled classes
 * starting within the next 24 hours. Scheduled hourly in
 * routes/console.php; needs a real scheduler/cron in production
 * (Vercel has none — run manually or via cPanel cron later).
 * Without SMTP configured it reports and marks nothing as sent.
 */
class SendLiveClassReminders extends Command
{
    protected $signature = 'classes:send-reminders';

    protected $description = 'Email live-class reminders (next 24h) to enrolled students, once each';

    public function handle(): int
    {
        $classes = LiveClass::where('status', 'scheduled')
            ->whereBetween('starts_at', [now(), now()->addDay()])
            ->with(['course:id,title', 'teacher:id,name', 'semester:id,semester_number'])
            ->orderBy('starts_at')->get();

        if ($classes->isEmpty()) {
            $this->info('No live classes starting in the next 24 hours.');

            return self::SUCCESS;
        }

        if (! StudentProfile::mailConfigured()) {
            $this->warn('Mail is not configured (MAIL_MAILER='.config('mail.default').'), so no reminder emails were sent and nothing was marked as sent. Students still see in-app reminders on their dashboard.');

            return self::SUCCESS;
        }

        $sent = 0;
        foreach ($classes as $class) {
            foreach ($class->eligibleStudents() as $student) {
                $already = ReminderRecord::where('live_class_id', $class->id)
                    ->where('user_id', $student->id)->exists();
                if ($already) {
                    continue;
                }
                try {
                    $student->notify(new LiveClassReminder($class));
                    ReminderRecord::create([
                        'live_class_id' => $class->id,
                        'user_id' => $student->id,
                        'sent_at' => now(),
                    ]);
                    $sent++;
                } catch (\Throwable $e) {
                    $this->error("Reminder failed for user {$student->id}, class {$class->id}: {$e->getMessage()}");
                }
            }
        }

        $this->info("Sent {$sent} live-class reminder(s) for {$classes->count()} class(es).");

        return self::SUCCESS;
    }
}
