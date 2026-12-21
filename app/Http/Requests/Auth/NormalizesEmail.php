<?php

namespace App\Http\Requests\Auth;

use Illuminate\Support\Str;

/**
 * Emails are matched case-insensitively: "Layla@Example.com" and "layla@example.com" are one account.
 */
trait NormalizesEmail
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }
}
