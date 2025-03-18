<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerificationController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Mark the authenticated user's email as verified.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function verifyEmail(Request $request): JsonResponse
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            return json_response(false, __('verification.already_verified'), null, 400);
        }

        $user->markEmailAsVerified();

        return json_response(true, __('verification.email_verified'));
    }

    /**
     * Mark the authenticated user's phone as verified.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function verifyPhone(Request $request): JsonResponse
    {
        $user = Auth::user();

        if ($user->phone_verified_at) {
            return json_response(false, __('verification.phone_already_verified'), null, 400);
        }

        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        // Here you would verify the code - this is just a placeholder
        // Typically, you'd check the code against one stored in cache or DB
        $isValidCode = true; // Replace with actual verification logic

        if (!$isValidCode) {
            return json_response(false, __('verification.invalid_code'), null, 400);
        }

        $user->phone_verified_at = now();
        $user->save();

        return json_response(true, __('verification.phone_verified'));
    }

    /**
     * Resend the email verification notification.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function resendEmailVerification(Request $request): JsonResponse
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            return json_response(false, __('verification.already_verified'), null, 400);
        }

        $user->sendEmailVerificationNotification();

        return json_response(true, __('verification.verification_sent'));
    }

    /**
     * Resend the phone verification code.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function resendPhoneVerification(Request $request): JsonResponse
    {
        $user = Auth::user();

        if ($user->phone_verified_at) {
            return json_response(false, __('verification.phone_already_verified'), null, 400);
        }

        // Here you would generate and send a new verification code
        // This is just a placeholder
        $verificationCode = rand(100000, 999999);

        // Store the code in cache or DB for later verification
        // And send it via SMS

        return json_response(true, __('verification.phone_verification_sent'));
    }
}
