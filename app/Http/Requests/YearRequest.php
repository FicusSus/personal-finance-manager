<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class YearRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['year' => ['nullable', 'integer', 'between:1970,2100']];
    }

    /** The requested year, the current one by default. */
    public function year(): int
    {
        return (int) ($this->validated('year') ?? now()->year);
    }
}
