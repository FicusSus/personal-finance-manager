<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Models\Category;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    /** Runs before validation. Creating is open to every signed-in user. */
    public function authorize(): Response
    {
        $category = $this->category();

        return $category ? Gate::inspect('update', $category) : Response::allow();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // The type is fixed at creation: changing it would contradict existing transactions.
            'type' => $this->category() ? ['prohibited'] : ['required', Rule::enum(TransactionType::class)],
            'name' => ['bail', 'required', 'string', 'max:60', $this->uniqueNameWithinType(...)],
            'color' => ['required', 'string', 'regex:/^#[0-9a-f]{6}$/i'],
            'icon' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
        ];
    }

    private function category(): ?Category
    {
        $category = $this->route('category');

        return $category instanceof Category ? $category : null;
    }

    private function uniqueNameWithinType(string $attribute, string $name, Closure $fail): void
    {
        $category = $this->category();
        $type = $category ? $category->type->value : $this->input('type');

        if (! is_string($type)) {
            return;
        }

        $exists = $this->user()->categories()
            ->where('type', $type)
            ->whereRaw('lower(name) = ?', [Str::lower($name)])
            ->when($category, fn ($query, Category $current) => $query->whereKeyNot($current->id))
            ->exists();

        if ($exists) {
            $fail("You already have an {$type} category with this name.");
        }
    }
}
