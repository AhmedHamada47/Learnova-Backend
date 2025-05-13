<?php

namespace App\Services\Tenant\Auth;

use App\Models\Tenant\Users\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
            'token' => $user->createToken('auth_token')->plainTextToken,
        ];
    }

    /**
     * Register a new user with the given data.
     *
     * @param array $data
     * @return array
     */
    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'type' => $data['type'] ?? 'student',
        ]);

        Auth::login($user);

        return [
            'user' => $user,
            'avatar' => $user->avatar,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ];
    }
}
