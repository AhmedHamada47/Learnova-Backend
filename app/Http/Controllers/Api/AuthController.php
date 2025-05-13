<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Tenant\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    protected AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Handle a login request to the application.
     *
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            $result = $this->authService->authenticate($credentials);

            return json_response(
                true,
                __('auth.login_success'),
                $result
            );
        } catch (ValidationException $e) {
            return json_response(
                false,
                $e->getMessage(),
                ['errors' => $e->errors()],
                401
            );
        } catch (\Exception $e) {
            return json_response(
                false,
                __('auth.login_error'),
                ['error' => $e->getMessage()],
                500
            );
        }
    }

    /**
     * Handle a registration request to the application.
     *
     * @param RegisterRequest $request
     * @return JsonResponse
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = $this->authService->register($data);

            return json_response(
                true,
                __('auth.register_success'),
                $result
            );
        } catch (ValidationException $e) {
            return json_response(
                false,
                $e->getMessage(),
                ['errors' => $e->errors()],
                422
            );
        } catch (\Exception $e) {
            return json_response(
                false,
                __('auth.register_error'),
                ['error' => $e->getMessage()],
                500
            );
        }
    }

    /**
     * Log the user out of the application.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {

        if (auth()->user()->currentAccessToken()->delete()) {
            return json_response(success: true, message: ('auth.logout_success'));
        }
        return json_response(success: false, message: ('messages.unknown_error'));
    }

    /**
     * Get the authenticated user.
     *
     * @return JsonResponse
     */
    public function me(): JsonResponse
    {
        $user = Auth::user();

        if (!$user) {
            return json_response(false, __('auth.unauthenticated'), null, 401);
        }

        return json_response(
            true,
            __('auth.user_info_retrieved'),
            [
                'user' => $user,
                'avatar' => $user->avatar,
            ]
        );
    }
}
