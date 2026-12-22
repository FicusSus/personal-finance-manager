<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionFilterRequest;
use App\Http\Requests\TransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\ReportService;
use App\Services\TransactionCsvExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function index(TransactionFilterRequest $request, ReportService $reports): AnonymousResourceCollection
    {
        $filters = $request->filters();

        $transactions = $request->user()->transactions()
            ->filter($filters)
            ->with('category')
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return TransactionResource::collection($transactions)->additional([
            'meta' => ['totals' => $reports->totals($request->user(), $filters)->toArray()],
        ]);
    }

    public function store(TransactionRequest $request): JsonResponse
    {
        $transaction = $request->user()->transactions()->create($request->validated());

        return TransactionResource::make($transaction->load('category'))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Transaction $transaction): TransactionResource
    {
        Gate::authorize('view', $transaction);

        return TransactionResource::make($transaction->load('category'));
    }

    public function update(TransactionRequest $request, Transaction $transaction): TransactionResource
    {
        $transaction->update($request->validated());

        return TransactionResource::make($transaction->load('category'));
    }

    public function destroy(Transaction $transaction): Response
    {
        Gate::authorize('delete', $transaction);

        $transaction->delete();

        return response()->noContent();
    }

    public function export(TransactionFilterRequest $request, TransactionCsvExporter $exporter): StreamedResponse
    {
        $user = $request->user();
        $filters = $request->filters();

        return response()->streamDownload(
            fn () => $exporter->stream($user, $filters),
            'transactions-'.now()->toDateString().'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
