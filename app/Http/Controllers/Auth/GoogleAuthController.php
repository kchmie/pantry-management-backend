<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OAuthAccount;
use App\Models\User;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    /**
     * Logowanie przez Google
     *
     * Przekierowuje użytkownika do Google w celu
     * uwierzytelnienia za pomocą protokołu OAuth.
     */
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Obsługa odpowiedzi Google OAuth
     *
     * Weryfikuje odpowiedź Google, tworzy konto nowego
     * użytkownika lub loguje istniejącego użytkownika.
     *
     * Po zakończeniu przekierowuje użytkownika do frontendu.
     * Istniejące konta z tym samym adresem e-mail
     * nie są automatycznie łączone.
     */
    public function callback(Request $request)
    {
        if ($request->query('error') === 'access_denied') {

            $expectedState = $request->session()->pull('state');
            $receivedState = $request->query('state');

            if (! is_string($expectedState) ||
                ! is_string($receivedState) ||
                $expectedState === '' ||
                ! hash_equals($expectedState, $receivedState)) {

                return $this->redirectWithError('INVALID_OAUTH_STATE');
            }

            return $this->redirectWithError('GOOGLE_AUTH_CANCELLED');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            return $this->redirectWithError('INVALID_OAUTH_STATE');
        } catch (TransferException $e) {
            return $this->redirectWithError('GOOGLE_AUTH_FAILED');
        }

        $googleId = $googleUser->getId();

        if (! is_string($googleId) || trim($googleId) === '' || strlen($googleId) > 255) {
            return $this->redirectWithError('INVALID_GOOGLE_ID');
        }

        $emailVerified = $googleUser->getRaw()['email_verified'] ?? false;

        if ($emailVerified !== true) {
            return $this->redirectWithError('GOOGLE_EMAIL_NOT_VERIFIED');
        }
        $oauthAccount = OAuthAccount::where('provider', 'google')
            ->where('provider_user_id', $googleId)
            ->first();
        if ($oauthAccount !== null) {
            $user = $oauthAccount->user;

            Auth::guard('web')->login($user);

            $request->session()->regenerate();

            return redirect()->away(config('app.frontend_url'));
        }
        $email = $googleUser->getEmail();

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            return $this->redirectWithError('INVALID_GOOGLE_EMAIL');
        }

        $email = strtolower($email);

        $existingUser = User::where('email', $email)->first();

        if ($existingUser !== null) {
            return $this->redirectWithError('ACCOUNT_ALREADY_EXISTS');
        }
        $name = $googleUser->getName();

        if (! is_string($name) || trim($name) === '') {
            $name = 'User';
        }

        $name = mb_substr(trim($name), 0, 255);

        try {
            $user = DB::transaction(function () use ($name, $email, $googleId) {

                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => null,
                ]);

                $user->markEmailAsVerified();

                $user->oauthAccounts()->create([
                    'provider' => 'google',
                    'provider_user_id' => $googleId,
                ]);

                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            return $this->redirectWithError('ACCOUNT_CONFLICT');
        }

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        return redirect()->away(config('app.frontend_url'));
    }

    private function redirectWithError(string $code)
    {
        return redirect()->away(
            config('app.frontend_url').'?'.http_build_query([
                'error' => $code,
            ])
        );
    }
}
