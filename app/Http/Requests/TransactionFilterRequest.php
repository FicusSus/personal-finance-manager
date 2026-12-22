<?php

namespace App\Http\Requests;

use App\Data\TransactionFilters;
use App\Enums\TransactionType;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionFilterRequest extends FormRequest
{
    private const int DEFAULT_PER_PAGE = 20;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::enum(TransactionType::class)],
            'category_id' => [
                'bail',
                'nullable',
                'integer',
                Rule::exists(Category::class, 'id')->where('user_id', $this->user()->id),
            ],
            'uncategorized' => ['nullable', 'boolean'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'bail',
                'nullable',
                'date_format:Y-m-d',
                Rule::when($this->filled('date_from'), 'after_or_equal:date_from'),
            ],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:5,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filters(): TransactionFilters
    {
        $categoryId = $this->validated('category_id');

        return new TransactionFilters(
            type: $this->enum('type', TransactionType::class),
            categoryId: $categoryId === null ? null : (int) $categoryId,
            uncategorized: $this->boolean('uncategorized'),
            dateFrom: $this->validated('date_from'),
            dateTo: $this->validated('date_to'),
            search: $this->validated('search'),
        );
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? self::DEFAULT_PER_PAGE);
    }
}
