<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

class PasswordResetLinkController extends Controller
{
    /**
     * Emails a reset link. The answer is the same whether or not the address has an account,
     * so the form cannot be used to find out who is registered.
     */
    public function store(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink($request->only('email'));

        return response()->json(['message' => __('إذا كان هذا البريد مسجّلاً لدينا، فستصلك رسالة خلال دقائق.')]);
    }
}
