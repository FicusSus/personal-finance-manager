<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;

/** Emails are stored in lower case, so "Ann@example.com" and "ann@example.com" are one account. */
trait NormalizesEmail
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }
    }
}
