<?php

namespace App\Notifications;

use DateTimeInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class StaffMessage extends Notification
{
    public function __construct(public string $kind, private ?string $link = null, private ?DateTimeInterface $expiresAt = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->greeting('Hello from Gold-Cheers');

        return match ($this->kind) {
            'invitation', 'reminder' => $message->subject($this->kind === 'reminder' ? 'Your Gold-Cheers staff invitation reminder' : 'You are invited to Gold-Cheers')->line('You have been invited to the Gold-Cheers staff portal. Set your own password to activate the account.')->action('Accept invitation', $this->link)->line('This private, single-use invitation expires in 48 hours. If you did not expect it, no action is needed.'),
            'verify-email' => $message->subject('Verify your new Gold-Cheers email address')->line('Confirm ownership of this address to complete the requested change. Your current email stays in use until confirmation.')->action('Verify email address', $this->link)->line($this->expiresAt ? 'This link expires at '.Carbon::instance($this->expiresAt)->utc()->format('d M Y H:i:s').' UTC. Delivery or retries do not extend this deadline.' : 'This link expires at the deadline shown in your account security page. Delivery or retries do not extend that deadline.'),
            'suspended' => $message->subject('Gold-Cheers account suspended')->line('Access to your staff account has been suspended. Contact your Gold-Cheers administrator for assistance.'),
            default => $message->subject('Gold-Cheers account activated')->line('Your account is active. Access is determined by its reviewed staff roles.')->action('Sign in', route('login')),
        };
    }
}
