<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    /**
     * Wysłanie linku do resetowania hasła.
     *
     * Wysyła wiadomość e-mail z linkiem do resetowania hasła.
     * Zwraca jednakową odpowiedź niezależnie od istnienia konta.
     * Konta OAuth bez hasła nie otrzymują wiadomości.
     */
    public function sendResetLink(ForgotPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            Password::sendResetLink([
                'email' => $validated['email'],
                fn ($query) => $query->whereNotNull('password'),
            ]);
        } catch (TransportExceptionInterface $e) {
            report($e);
        }

        return response()->json([
            'message' => 'If an eligible account exists, a password reset link will be sent.',
        ], 200);
    }

    /**
     * Resetowanie hasła.
     *
     * Ustawia nowe hasło na podstawie poprawnego tokenu.
     * Token jest ważny przez 60 minut i może zostać użyty tylko raz
     * w standardowym, sekwencyjnym przebiegu operacji.
     * Konta OAuth bez hasła nie mogą korzystać z tego mechanizmu.
     */
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated[] = fn ($query) => $query->whereNotNull('password');
        $status = Password::reset(
            $validated,
            function (User $user, string $password) {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();
                event(new PasswordReset($user));
            }
        );
        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'Password reset successful.',
            ], 200);
        } else {
            return response()->json([
                'code' => 'INVALID_RESET_TOKEN',
                'message' => 'Invalid or expired password reset token.',
            ], 422);
        }
    }
}
