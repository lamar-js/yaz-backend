<?php

namespace App\Http\Requests\Auth;

/**
 * Shared auth rules and Arabic messages. Passwords: at least 8 characters with a number,
 * as the sign-up and reset screens say.
 */
trait AuthRules
{
    /** @return array<int, string> */
    protected function passwordRules(): array
    {
        return ['required', 'string', 'min:8', 'max:255', 'regex:/\d/', 'confirmed'];
    }

    /** @return array<string, string> */
    protected function passwordMessages(): array
    {
        return [
            'password.required' => __('اكتب كلمة المرور.'),
            'password.min' => __('يجب ألا تقل كلمة المرور عن ٨ أحرف.'),
            'password.max' => __('كلمة المرور طويلة جداً.'),
            'password.regex' => __('يجب أن تحتوي كلمة المرور على رقم واحد على الأقل.'),
            'password.confirmed' => __('كلمتا المرور غير متطابقتين.'),
        ];
    }

    /** @return array<string, string> */
    protected function emailMessages(): array
    {
        return [
            'email.required' => __('اكتب بريدك الإلكتروني.'),
            'email.email' => __('اكتب بريداً إلكترونياً صحيحاً، مثل name@example.com.'),
            'email.max' => __('البريد الإلكتروني طويل جداً.'),
        ];
    }
}
