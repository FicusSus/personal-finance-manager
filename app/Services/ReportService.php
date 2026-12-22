<?php

namespace App\Services;

use App\Data\CategoryTotal;
use App\Data\Dashboard;
use App\Data\DateRange;
use App\Data\PeriodReport;
use App\Data\SeriesPoint;
use App\Data\Totals;
use App\Data\TransactionFilters;
use App\Enums\TransactionType;
use App\Models\User;
use Carbon\CarbonImmutable;

class ReportService
{
    private const string TOTALS_SQL = <<<'SQL'
        COALESCE(SUM(amount_cents) FILTER (WHERE type = 'income'), 0)::bigint AS income,
        COALESCE(SUM(amount_cents) FILTER (WHERE type = 'expense'), 0)::bigint AS expense
    SQL;

    private const int TREND_MONTHS = 6;

    private const int RECENT_TRANSACTIONS = 6;

    public function __construct(private readonly BudgetUsageCalculator $budgetUsage) {}

    public function dashboard(User $user, string $month): Dashboard
    {
        $range = DateRange::month($month);
        $budget = $user->budgets()->where('month', $range->from->toDateString())->first();

        return new Dashboard(
            month: $month,
            allTime: $this->totals($user),
            totals: $this->totalsBetween($user, $range),
            previousTotals: $this->totalsBetween($user, $this->previousMonth($range)),
            trend: $this->monthlySeries($user, DateRange::monthsEndingAt($month, self::TREND_MONTHS)),
            expenseDistribution: $this->categoryBreakdown($user, $range, TransactionType::Expense),
            budget: $budget ? $this->budgetUsage->calculate($budget) : null,
            recentTransactions: $user->transactions()
                ->with('category')
                ->orderByDesc('occurred_on')
                ->orderByDesc('id')
                ->limit(self::RECENT_TRANSACTIONS)
                ->get(),
        );
    }

    public function monthly(User $user, string $month): PeriodReport
    {
        $range = DateRange::month($month);

        return $this->report($user, $range, $this->previousMonth($range), $this->dailySeries($user, $range));
    }

    public function yearly(User $user, int $year): PeriodReport
    {
        $range = DateRange::year($year);

        return $this->report($user, $range, DateRange::year($year - 1), $this->monthlySeries($user, $range));
    }

    public function totals(User $user, TransactionFilters $filters = new TransactionFilters): Totals
    {
        $row = $user->transactions()->filter($filters)->toBase()->selectRaw(self::TOTALS_SQL)->first();

        return new Totals((int) $row?->income, (int) $row?->expense);
    }

    /** @param list<SeriesPoint> $series */
    private function report(User $user, DateRange $range, DateRange $previous, array $series): PeriodReport
    {
        return new PeriodReport(
            range: $range,
            totals: $this->totalsBetween($user, $range),
            previousTotals: $this->totalsBetween($user, $previous),
            series: $series,
            expenseBreakdown: $this->categoryBreakdown($user, $range, TransactionType::Expense),
            incomeBreakdown: $this->categoryBreakdown($user, $range, TransactionType::Income),
        );
    }

    private function previousMonth(DateRange $range): DateRange
    {
        return DateRange::month($range->from->subMonth()->format('Y-m'));
    }

    private function totalsBetween(User $user, DateRange $range): Totals
    {
        [$from, $to] = $range->toDates();

        return $this->totals($user, new TransactionFilters(dateFrom: $from, dateTo: $to));
    }

    /** @return list<SeriesPoint> */
    private function dailySeries(User $user, DateRange $range): array
    {
        return $this->series($user, $range, 'YYYY-MM-DD', 'Y-m-d', fn (CarbonImmutable $date) => $date->addDay());
    }

    /** @return list<SeriesPoint> */
    private function monthlySeries(User $user, DateRange $range): array
    {
        return $this->series($user, $range, 'YYYY-MM', 'Y-m', fn (CarbonImmutable $date) => $date->addMonth());
    }

    /**
     * Groups transactions by period and fills the gaps, so charts always get a continuous axis.
     *
     * @param  callable(CarbonImmutable): CarbonImmutable  $next
     * @return list<SeriesPoint>
     */
    private function series(User $user, DateRange $range, string $sqlFormat, string $phpFormat, callable $next): array
    {
        $rows = $user->transactions()
            ->toBase()
            ->whereBetween('occurred_on', $range->toDates())
            ->selectRaw('to_char(occurred_on, ?) AS period, '.self::TOTALS_SQL, [$sqlFormat])
            ->groupByRaw('1')
            ->get()
            ->keyBy('period');

        $points = [];

        for ($date = $range->from; $date->lessThanOrEqualTo($range->to); $date = $next($date)) {
            $period = $date->format($phpFormat);
            $row = $rows->get($period);
            $points[] = new SeriesPoint($period, new Totals((int) $row?->income, (int) $row?->expense));
        }

        return $points;
    }

    /** @return list<CategoryTotal> Largest amount first */
    private function categoryBreakdown(User $user, DateRange $range, TransactionType $type): array
    {
        $rows = $user->transactions()
            ->toBase()
            ->where('type', $type->value)
            ->whereBetween('occurred_on', $range->toDates())
            ->selectRaw('category_id, SUM(amount_cents)::bigint AS amount, COUNT(*) AS transaction_count')
            ->groupBy('category_id')
            ->orderByDesc('amount')
            ->orderBy('category_id')
            ->get();

        $categories = $user->categories()->whereKey($rows->pluck('category_id')->filter())->get()->keyBy('id');
        $total = (int) $rows->sum('amount');

        return array_values($rows->map(fn (object $row) => new CategoryTotal(
            category: $categories->get($row->category_id),
            amountCents: (int) $row->amount,
            transactionCount: (int) $row->transaction_count,
            percentage: round($row->amount / $total * 100, 1),
        ))->all());
    }
}
