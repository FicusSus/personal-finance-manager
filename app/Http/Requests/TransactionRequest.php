<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    /** Largest accepted amount: 999,999,999.99. */
    public const int MAX_AMOUNT_CENTS = 99_999_999_999;

    /** Runs before validation. Creating is open to every signed-in user. */
    public function authorize(): Response
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction ? Gate::inspect('update', $transaction) : Response::allow();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $type = $this->input('type');

        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'category_id' => [
                'bail',
                'present',
                'nullable',
                'integer',
                Rule::exists(Category::class, 'id')
                    ->where('user_id', $this->user()->id)
                    ->where('type', is_string($type) ? $type : ''),
            ],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:'.self::MAX_AMOUNT_CENTS],
            'description' => ['nullable', 'string', 'max:255'],
            // "Tomorrow" on the server may already be today in the user's time zone.
            'occurred_on' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1970-01-01', 'before_or_equal:tomorrow'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'category_id.exists' => 'Choose one of your categories that matches the transaction type.',
            'occurred_on.before_or_equal' => 'The transaction date cannot be in the future.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'amount_cents' => 'amount',
            'category_id' => 'category',
            'occurred_on' => 'date',
        ];
    }
}
