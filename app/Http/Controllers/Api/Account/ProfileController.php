<?php

namespace App\Http\Controllers\Api\Account;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

/**
 * "تعديل الملف الشخصي": the name. The email is not changed here (it would need verifying).
 */
class ProfileController extends Controller
{
    public function update(Request $request): UserResource
    {
        $validated = $request->validate(
            ['name' => ['required', 'string', 'max:100']],
            ['name.required' => __('اكتب اسمك.'), 'name.max' => __('الاسم طويل جداً.')],
        );

        $user = $request->user();
        $user->update(['name' => $validated['name']]);

        return new UserResource($user);
    }
}
