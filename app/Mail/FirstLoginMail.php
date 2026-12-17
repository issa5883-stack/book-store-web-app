<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Welcomes a user and tells them their account was accessed for the first time.
 */
class FirstLoginMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public Carbon $loggedInAt;

    public function __construct(public User $user)
    {
        $this->loggedInAt = now();
        $this->afterCommit();
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Welcome to :app: your first sign-in', ['app' => config('app.name')]),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.first-login',
            text: 'mail.first-login-text',
        );
    }

    /**
     * All delivery attempts failed: let the user's next login send the email.
     */
    public function failed(Throwable $exception): void
    {
        $this->user->resetFirstLoginNotification();
    }
}
