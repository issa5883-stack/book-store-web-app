<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * Sign up / sign in with a Google account.
 */
class GoogleAuthController extends Controller
{
    public function redirect(): SymfonyRedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return $this->failed(__('Google sign-in is not available right now.'));
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return $this->failed(__('Google sign-in was cancelled.'));
        }

        try {
            /** @var GoogleUser $googleUser */
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed(__('Could not sign in with Google. Please try again.'));
        }

        $isEmailVerified = filter_var($googleUser->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $googleUser->getId() || ! $googleUser->getEmail() || ! $isEmailVerified) {
            return $this->failed(__('Your Google account needs a verified email address.'));
        }

        $user = User::where('google_id', $googleUser->getId())->first();

        if ($user) {
            return $this->signIn($request, $user);
        }

        $user = User::where('email', $googleUser->getEmail())->first();

        if (! $user) {
            return $this->signIn($request, $this->register($googleUser));
        }

        if ($user->google_id) {
            return $this->failed(__('This email is already connected to another Google account.'));
        }

        // Anyone can sign up with an email they do not own, so an unverified account is
        // connected only after its password is entered (see AuthController::signIn).
        if (! $user->hasVerifiedEmail()) {
            $request->session()->put('pending_google_link', [
                'google_id' => $googleUser->getId(),
                'email' => $user->email,
            ]);

            return $this->failed(__('You already have an account with this email. Sign in with your password once to connect Google.'))
                ->withInput(['email' => $user->email]);
        }

        $user->linkGoogle($googleUser->getId());

        return $this->signIn($request, $user);
    }

    private function register(GoogleUser $googleUser): User
    {
        $user = new User([
            'name' => Str::limit($googleUser->getName() ?: Str::before($googleUser->getEmail(), '@'), 255, ''),
            'email' => $googleUser->getEmail(),
            'password' => Str::random(40), // unknown to everyone: the account signs in with Google
        ]);
        $user->linkGoogle($googleUser->getId());

        return $user;
    }

    private function signIn(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        $response = redirect()->intended(route('my-books.index'));

        return $user->wasRecentlyCreated
            ? $response->with('success', __('Welcome :name! Your account is ready.', ['name' => $user->name]))
            : $response;
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('error', $message);
    }
}
