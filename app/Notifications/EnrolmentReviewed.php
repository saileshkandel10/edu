<?php

namespace App\Notifications;

use App\Models\Enrolment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emailed when an admin approves/rejects an enrolment — but only sent
 * when a real mail transport is configured (see Enrolment::notifyReviewed
 * guard in the admin controller). The in-app dashboard notice is the
 * primary channel until SMTP is set up.
 */
class EnrolmentReviewed extends Notification
{
    public function __construct(public Enrolment $enrolment) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $course = $this->enrolment->course?->title ?? 'your course';
        $approved = $this->enrolment->status === 'approved';

        $message = (new MailMessage)
            ->subject($approved
                ? 'Enrolment approved: '.$course.' — Aarem Online Educational Academy'
                : 'Enrolment update: '.$course.' — Aarem Online Educational Academy')
            ->greeting('Namaste '.$notifiable->name.',')
            ->line($approved
                ? 'Your enrolment in "'.$course.'" has been approved. If a fee applies, you can pay online from your dashboard (eSewa/Khalti/manual) or ask the academy on WhatsApp.'
                : 'Your enrolment request for "'.$course.'" could not be approved at this time. Please contact the academy on WhatsApp for guidance.');

        if ($this->enrolment->note) {
            $message->line('Note from the academy: '.$this->enrolment->note);
        }

        return $message->action('Open your dashboard', route('dashboard'))
            ->line('Learn Smart. Achieve More.');
    }
}
