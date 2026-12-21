<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use AuthRules, NormalizesEmail;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('اكتب اسمك.'),
            'name.max' => __('الاسم طويل جداً.'),
            'email.unique' => __('هذا البريد مسجّل لدينا بالفعل.'),
            'terms.accepted' => __('يجب الموافقة على الشروط والأحكام وسياسة الخصوصية.'),
            ...$this->emailMessages(),
            ...$this->passwordMessages(),
        ];
    }
}
