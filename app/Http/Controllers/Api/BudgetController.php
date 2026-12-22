<?php

namespace App\Http\Controllers\Api;

use App\Actions\SaveBudget;
use App\Http\Controllers\Controller;
use App\Http\Requests\BudgetRequest;
use App\Http\Requests\MonthRequest;
use App\Http\Resources\BudgetResource;
use App\Models\Budget;
use App\Services\BudgetUsageCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BudgetController extends Controller
{
    private const int PER_PAGE = 12;

    public function __construct(private readonly BudgetUsageCalculator $usage) {}

    public function index(MonthRequest $request): AnonymousResourceCollection
    {
        $budgets = $request->user()->budgets()
            ->when($request->validated('month'), fn ($query, string $month) => $query->where('month', $month.'-01'))
            ->orderByDesc('month')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $usages = $this->usage->calculateMany($budgets->getCollection());

        return BudgetResource::collection($budgets->setCollection(collect($usages)));
    }

    public function store(BudgetRequest $request, SaveBudget $saveBudget): JsonResponse
    {
        $budget = $saveBudget->handle(
            $request->user()->budgets()->make(),
            $request->budgetAttributes(),
            $request->limits(),
        );

        return $this->toResource($budget)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Budget $budget): BudgetResource
    {
        Gate::authorize('view', $budget);

        return $this->toResource($budget);
    }

    public function update(BudgetRequest $request, Budget $budget, SaveBudget $saveBudget): BudgetResource
    {
        return $this->toResource(
            $saveBudget->handle($budget, $request->budgetAttributes(), $request->limits()),
        );
    }

    public function destroy(Budget $budget): Response
    {
        Gate::authorize('delete', $budget);

        $budget->delete();

        return response()->noContent();
    }

    private function toResource(Budget $budget): BudgetResource
    {
        return BudgetResource::make($this->usage->calculate($budget));
    }
}
