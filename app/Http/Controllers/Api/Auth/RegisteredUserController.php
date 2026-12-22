<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RegisteredUserController extends Controller
{
    /**
     * Creates the account and signs the person in.
     */
    public function store(RegisterRequest $request): JsonResponse
    {
        abort_if(! config('auth.registration_open') && User::query()->exists(), 403, __('إنشاء الحسابات مقفل في هذا الموقع.'));

        $user = User::create($request->safe()->only(['name', 'email', 'password']));

        event(new Registered($user));
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new UserResource($user))->response()->setStatusCode(201);
    }
}
