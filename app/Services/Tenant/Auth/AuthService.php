<?php

namespace App\Services\Tenant\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Attempt to authenticate a user using the given credentials.
     *
     * @param array $credentials
     * @return array
     * @throws ValidationException
     */
    public function authenticate(array $credentials): array
    {
        $fieldType = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $authData = [
            $fieldType => $credentials['login'],
            'password' => $credentials['password']
        ];

        if (!Auth::attempt($authData, $credentials['remember'] ?? false)) {
            throw ValidationException::withMessages([
                'login' => [__('auth.failed')],
            ]);
        }

        $user = Auth::user();

        return [
            'user' => $user,
            'avatar' => $user->avatar,
        ];
    }
}
