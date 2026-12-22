<?php

namespace App\Http\Requests\Auth;

use App\Enums\Currency;
use App\Http\Requests\NormalizesEmail;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use NormalizesEmail;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::defaults()],
            'currency' => ['required', Rule::enum(Currency::class)],
        ];
    }
}
