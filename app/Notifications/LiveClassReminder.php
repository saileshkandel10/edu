<?php

namespace App\Notifications;

use App\Models\LiveClass;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emailed by `php artisan classes:send-reminders` for classes starting
 * within 24 hours — only when real SMTP is configured. The meeting link
 * is deliberately NOT in the email; students join from the timetable.
 */
class LiveClassReminder extends Notification
{
    public function __construct(public LiveClass $liveClass) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $class = $this->liveClass;

        return (new MailMessage)
            ->subject('Live class reminder: '.$class->title.' — Aarem Online Educational Academy')
            ->greeting('Namaste '.$notifiable->name.',')
            ->line('Your live class "'.$class->title.'" is coming up: '.$class->when_label.'.')
            ->when($class->course, fn (MailMessage $m) => $m->line('Course: '.$class->course->title))
            ->when($class->teacher, fn (MailMessage $m) => $m->line('Teacher: '.$class->teacher->name))
            ->line('Joining opens 15 minutes before class from your Live Classes timetable.')
            ->action('Open Live Classes', route('live-classes.index'))
            ->line('Learn Smart. Achieve More.');
    }
}
