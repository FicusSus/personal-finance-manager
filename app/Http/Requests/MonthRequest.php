<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MonthRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['month' => ['bail', 'nullable', 'date_format:Y-m', 'after_or_equal:1970-01', 'before:2101-01']];
    }

    /** The requested month in YYYY-MM format, the current one by default. */
    public function month(): string
    {
        return $this->validated('month') ?? now()->format('Y-m');
    }
}
