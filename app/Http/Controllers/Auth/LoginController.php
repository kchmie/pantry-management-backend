<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Logowanie użytkownika
     *
     * Uwierzytelnia użytkownika za pomocą adresu e-mail i hasła
     * oraz tworzy sesję. Wymaga wcześniejszego pobrania
     * ciasteczka CSRF z endpointu GET /sanctum/csrf-cookie.
     *
     * Limit: 5 żądań na minutę.
     */
    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        if (! Auth::guard('web')->attempt($credentials)) {
            return response()->json([
                'code' => 'INVALID_CREDENTIALS',
                'message' => 'Invalid email or password',
            ], 401);
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Login successful',
        ], 200);
    }

    /**
     * Wylogowanie użytkownika
     *
     * Wylogowuje uwierzytelnionego użytkownika,
     * unieważnia sesję i regeneruje token CSRF.
     *
     * Wymaga aktywnej sesji użytkownika oraz tokenu CSRF.
     */
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logout successful',
        ], 200);
    }
}
