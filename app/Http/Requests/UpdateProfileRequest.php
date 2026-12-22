<?php

namespace App\Http\Requests;

use App\Enums\Currency;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    use NormalizesEmail;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user())],
            'currency' => ['required', Rule::enum(Currency::class)],
        ];
    }
}
