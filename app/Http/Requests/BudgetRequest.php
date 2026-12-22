<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Category;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BudgetRequest extends FormRequest
{
    /** Runs before validation. Creating is open to every signed-in user. */
    public function authorize(): Response
    {
        $budget = $this->budget();

        return $budget ? Gate::inspect('update', $budget) : Response::allow();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // A budget stays in the month it was created for.
            'month' => $this->budget()
                ? ['prohibited']
                : ['bail', 'required', 'date_format:Y-m', $this->monthWithoutBudget(...)],
            'limit_cents' => ['required', 'integer', 'min:1', 'max:'.TransactionRequest::MAX_AMOUNT_CENTS],
            'alert_threshold' => ['required', 'integer', 'between:1,100'],
            'limits' => ['present', 'array', 'max:100'],
            'limits.*' => ['array:category_id,limit_cents'],
            'limits.*.category_id' => [
                'bail',
                'required',
                'integer',
                'distinct',
                Rule::exists(Category::class, 'id')
                    ->where('user_id', $this->user()->id)
                    ->where('type', TransactionType::Expense->value),
            ],
            'limits.*.limit_cents' => ['required', 'integer', 'min:1', 'max:'.TransactionRequest::MAX_AMOUNT_CENTS],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (array_sum(array_column($this->limits(), 'limit_cents')) > $this->integer('limit_cents')) {
                    $validator->errors()->add('limits', 'Category limits add up to more than the monthly limit.');
                }
            },
        ];
    }

    /** @return array<string, mixed> */
    public function budgetAttributes(): array
    {
        $attributes = $this->safe(['limit_cents', 'alert_threshold']);

        return $this->budget() ? $attributes : [...$attributes, 'month' => $this->validated('month').'-01'];
    }

    /** @return list<array{category_id: int, limit_cents: int}> */
    public function limits(): array
    {
        return array_map(fn (array $limit) => [
            'category_id' => (int) $limit['category_id'],
            'limit_cents' => (int) $limit['limit_cents'],
        ], array_values($this->array('limits')));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['limits.*.category_id.exists' => 'Choose one of your expense categories.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'limit_cents' => 'monthly limit',
            'alert_threshold' => 'warning threshold',
            'limits.*.category_id' => 'category',
            'limits.*.limit_cents' => 'category limit',
        ];
    }

    private function budget(): ?Budget
    {
        $budget = $this->route('budget');

        return $budget instanceof Budget ? $budget : null;
    }

    private function monthWithoutBudget(string $attribute, string $month, Closure $fail): void
    {
        if ($this->user()->budgets()->where('month', $month.'-01')->exists()) {
            $fail('You already have a budget for this month.');
        }
    }
}
