<?php

namespace Tests\Feature;

use App\Mail\FirstLoginMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class FirstLoginNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): void
    {
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect(route('my-books.index'));
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'));
    }

    public function test_the_email_is_sent_only_on_the_first_login(): void
    {
        Mail::fake();
        $user = User::factory()->create(['password' => 'secret123']);

        $this->signIn($user);
        $this->signIn($user);

        Mail::assertQueuedCount(1);
        Mail::assertQueued(FirstLoginMail::class, $user->email);
        $this->assertNotNull($user->refresh()->first_login_notification_sent_at);
    }

    public function test_signing_up_counts_as_the_first_login(): void
    {
        Mail::fake();

        $this->post(route('sign_up.submit'), [
            'name' => 'Sara',
            'email' => 'sara@test.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);
        $this->post(route('logout'));
        $this->signIn(User::sole());

        Mail::assertQueuedCount(1);
    }

    public function test_a_failed_login_sends_nothing(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'wrong']);

        Mail::assertNothingOutgoing();
    }

    public function test_a_mail_failure_does_not_block_login_and_is_retried_next_time(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        Mail::shouldReceive('to')->twice()->andThrow(new RuntimeException('Mail server is down'));

        $this->signIn($user);
        $this->assertNull($user->refresh()->first_login_notification_sent_at);

        $this->signIn($user);
    }

    public function test_a_queued_email_that_finally_fails_is_sent_again_on_the_next_login(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['first_login_notification_sent_at' => now()])->save();

        (new FirstLoginMail($user))->failed(new RuntimeException('Mail server is down'));

        $this->assertNull($user->refresh()->first_login_notification_sent_at);
    }

    public function test_the_email_welcomes_the_user_and_mentions_the_first_access(): void
    {
        $user = User::factory()->make(['name' => 'Sara']);
        $mail = new FirstLoginMail($user);

        $mail->assertSeeInHtml('Welcome Sara!');
        $mail->assertSeeInHtml('accessed for the first time');
        $mail->assertSeeInText('accessed for the first time');
        (new FirstLoginMail($user))->locale('ar')->assertSeeInHtml('dir="rtl"', false);
    }
}
