<?php

namespace App\Listeners;

use App\Mail\FirstLoginMail;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Runs on every successful user sign-in (password, Google, right after sign-up, or a returning
 * "remember me" visitor): counts the login and, the first time only, emails the user.
 */
class RecordLogin
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->logins()->create();

        $this->notifyFirstLogin($event->user);
    }

    private function notifyFirstLogin(User $user): void
    {
        // The conditional update lets only one of several simultaneous logins send the email.
        $isFirstLogin = User::whereKey($user->id)
            ->whereNull('first_login_notification_sent_at')
            ->update(['first_login_notification_sent_at' => now()]) === 1;

        if (! $isFirstLogin) {
            return;
        }

        try {
            Mail::to($user)->locale(app()->getLocale())->send(new FirstLoginMail($user));
        } catch (Throwable $exception) {
            // A mail problem must never block signing in; the next login tries again.
            report($exception);
            $user->resetFirstLoginNotification();
        }
    }
}
