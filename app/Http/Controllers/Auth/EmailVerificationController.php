<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailVerificationController extends Controller
{
    /**
     * Weryfikacja adresu e-mail
     *
     * Potwierdza adres e-mail użytkownika na podstawie
     * podpisanego linku weryfikacyjnego.
     *
     * Po poprawnej weryfikacji przekierowuje użytkownika
     * do aplikacji frontendowej.
     *  Link zawiera dodatkowe parametry expires oraz signature,
     *  generowane automatycznie przez Laravel.
     *  Nieprawidłowy lub wygasły link zwraca HTTP 403.
     *  Brak użytkownika zwraca HTTP 404.
     */
    public function verify(int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);
        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403);
        }
        if (! $user->hasVerifiedEmail()) {
            if ($user->markEmailAsVerified()) {
                event(new Verified($user));
            }
        }

        return redirect(config('app.frontend_url').'/email-verified');
    }

    /**
     * Ponowna wysyłka wiadomości weryfikacyjnej
     *
     * Wysyła nowy link weryfikacyjny zalogowanemu
     * użytkownikowi, jeżeli jego adres e-mail
     * nie został jeszcze zweryfikowany.
     */
    public function resend(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Email already verified.',
            ], 200);
        }
        try {
            $user->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface $e) {
            report($e);

            return response()->json([
                'code' => 'EMAIL_DELIVERY_FAILED',
                'message' => 'Unable to send verification email. Please try again later.',
            ], 503);
        }

        return response()->json([
            'message' => 'Verification email sent.',
        ], 200);
    }
}
