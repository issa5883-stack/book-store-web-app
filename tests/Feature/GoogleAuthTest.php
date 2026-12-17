<?php

namespace Tests\Feature;

use App\Mail\FirstLoginMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function fakeGoogleUser(array $overrides = []): void
    {
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'google-123',
            'name' => 'Sara Ahmad',
            'email' => 'sara@gmail.com',
            'email_verified' => true,
            ...$overrides,
        ]));
    }

    private function configureGoogle(): void
    {
        config(['services.google.client_id' => 'test-id', 'services.google.client_secret' => 'test-secret']);
    }

    public function test_the_google_button_is_shown_only_when_google_is_configured(): void
    {
        config(['services.google.client_id' => null]);
        $this->get(route('login'))->assertDontSee('Continue with Google');

        $this->configureGoogle();
        $this->get(route('login'))->assertSee('Continue with Google');
        $this->get(route('sign_up'))->assertSee(route('google.redirect'), false);
    }

    public function test_redirect_sends_the_visitor_to_google(): void
    {
        $this->configureGoogle();

        $response = $this->get(route('google.redirect'));

        $response->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/', $response->headers->get('Location'));
    }

    public function test_redirect_without_configuration_returns_to_login_with_an_error(): void
    {
        config(['services.google.client_id' => null]);

        $this->get(route('google.redirect'))->assertRedirect(route('login'))->assertSessionHas('error');
    }

    public function test_a_new_google_user_gets_an_account(): void
    {
        $this->fakeGoogleUser();

        $this->get(route('google.callback'))->assertRedirect(route('my-books.index'));

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['sara@gmail.com', 'google-123'], [$user->email, $user->google_id]);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_a_returning_google_user_signs_in_and_is_emailed_only_once(): void
    {
        Mail::fake();
        $this->fakeGoogleUser();

        $this->get(route('google.callback'));
        $this->post(route('logout'));
        $this->get(route('google.callback'))->assertRedirect(route('my-books.index'));

        $this->assertSame(2, User::sole()->logins()->count());
        Mail::assertQueuedCount(1);
        Mail::assertQueued(FirstLoginMail::class, 'sara@gmail.com');
    }

    public function test_an_account_with_a_verified_email_is_linked(): void
    {
        $user = User::factory()->create(['email' => 'sara@gmail.com']);
        $this->fakeGoogleUser();

        $this->get(route('google.callback'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->refresh()->google_id);
    }

    public function test_an_unverified_account_is_linked_only_after_its_password_is_entered(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'sara@gmail.com', 'password' => 'secret123']);
        $this->fakeGoogleUser();

        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
        $this->assertNull($user->refresh()->google_id);

        $this->post(route('login.submit'), ['email' => 'sara@gmail.com', 'password' => 'secret123']);
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->refresh()->google_id);
    }

    public function test_signing_in_to_a_different_account_does_not_link_the_pending_google_account(): void
    {
        User::factory()->unverified()->create(['email' => 'sara@gmail.com']);
        $other = User::factory()->create(['password' => 'secret123']);
        $this->fakeGoogleUser();

        $this->get(route('google.callback'));
        $this->post(route('login.submit'), ['email' => $other->email, 'password' => 'secret123']);

        $this->assertAuthenticatedAs($other);
        $this->assertSame(0, User::whereNotNull('google_id')->count());
    }

    public function test_an_account_connected_to_another_google_account_is_not_taken_over(): void
    {
        $user = User::factory()->create(['email' => 'sara@gmail.com']);
        $user->linkGoogle('google-999');
        $this->fakeGoogleUser();

        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHas('error');

        $this->assertGuest();
        $this->assertSame('google-999', $user->refresh()->google_id);
    }

    public function test_an_unverified_google_email_is_refused(): void
    {
        $this->fakeGoogleUser(['email_verified' => false]);

        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHas('error');

        $this->assertSame(0, User::count());
    }

    public function test_cancelled_and_failed_callbacks_return_to_login_with_an_error(): void
    {
        $this->get(route('google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Google sign-in was cancelled.');

        Socialite::shouldReceive('driver->user')->andThrow(new InvalidStateException);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Could not sign in with Google. Please try again.');
        $this->assertGuest();
    }
}
