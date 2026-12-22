<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Tests\TestCase;

class ReportTest extends TestCase
{
    private User $user;

    private Category $food;

    private Category $rent;

    private Category $salary;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->food = Category::factory()->for($this->user)->create(['name' => 'Food']);
        $this->rent = Category::factory()->for($this->user)->create(['name' => 'Rent']);
        $this->salary = Category::factory()->income()->for($this->user)->create(['name' => 'Salary']);
        $this->actingAs($this->user);

        $this->record($this->salary, 200_000, '2026-01-31', 'January pay');
        $this->record($this->salary, 300_000, '2026-02-01', 'February pay');
        $this->record($this->rent, 75_000, '2026-02-01', 'Rent');
        $this->record($this->food, 20_000, '2026-02-14', 'Dinner');
        $this->record($this->food, 5_000, '2026-02-28', 'Snacks');
        $this->record($this->food, 10_000, '2025-12-31', 'Party');
    }

    private function record(Category $category, int $cents, string $date, string $description): void
    {
        Transaction::factory()->inCategory($category)->create([
            'amount_cents' => $cents,
            'occurred_on' => $date,
            'description' => $description,
        ]);
    }

    public function test_monthly_report_has_totals_daily_series_and_breakdown(): void
    {
        $this->getJson('/api/v1/reports/monthly?month=2026-02')
            ->assertOk()
            ->assertJsonPath('data.date_from', '2026-02-01')
            ->assertJsonPath('data.date_to', '2026-02-28')
            ->assertJsonPath('data.totals', ['income_cents' => 300_000, 'expense_cents' => 100_000, 'net_cents' => 200_000])
            ->assertJsonPath('data.previous_totals.income_cents', 200_000)
            ->assertJsonCount(28, 'data.series')
            ->assertJsonPath('data.series.13.period', '2026-02-14')
            ->assertJsonPath('data.series.13.expense_cents', 20_000)
            ->assertJsonPath('data.series.14.expense_cents', 0)
            ->assertJsonPath('data.expense_breakdown.0.category.name', 'Rent')
            ->assertJsonPath('data.expense_breakdown.1.amount_cents', 25_000)
            ->assertJsonPath('data.expense_breakdown.1.transaction_count', 2)
            ->assertJsonPath('data.income_breakdown.0.category.name', 'Salary');
    }

    public function test_breakdown_percentages_and_uncategorized_group(): void
    {
        Transaction::factory()->for($this->user)->create(['amount_cents' => 100_000, 'occurred_on' => '2026-02-20']);

        $breakdown = $this->getJson('/api/v1/reports/monthly?month=2026-02')->json('data.expense_breakdown');

        $this->assertNull($breakdown[0]['category']);
        $this->assertEquals([50, 37.5, 12.5], array_column($breakdown, 'percentage'));
    }

    public function test_yearly_report_has_twelve_months_and_excludes_other_years(): void
    {
        $this->getJson('/api/v1/reports/yearly?year=2026')
            ->assertOk()
            ->assertJsonPath('data.totals.income_cents', 500_000)
            ->assertJsonPath('data.totals.expense_cents', 100_000)
            ->assertJsonPath('data.previous_totals.expense_cents', 10_000)
            ->assertJsonCount(12, 'data.series')
            ->assertJsonPath('data.series.1.period', '2026-02')
            ->assertJsonPath('data.series.1.net_cents', 200_000);
    }

    public function test_report_periods_are_validated(): void
    {
        $this->getJson('/api/v1/reports/monthly?month=2026-2-1')->assertJsonValidationErrors('month');
        $this->getJson('/api/v1/reports/yearly?year=abc')->assertJsonValidationErrors('year');
    }

    public function test_dashboard_combines_balance_month_trend_and_budget(): void
    {
        Budget::factory()->for($this->user)->create(['month' => '2026-02-01', 'limit_cents' => 100_000]);

        $this->getJson('/api/v1/dashboard?month=2026-02')
            ->assertOk()
            ->assertJsonPath('data.all_time.net_cents', 390_000)
            ->assertJsonPath('data.totals.net_cents', 200_000)
            ->assertJsonPath('data.previous_totals.net_cents', 200_000)
            ->assertJsonCount(6, 'data.trend')
            ->assertJsonPath('data.trend.0.period', '2025-09')
            ->assertJsonPath('data.trend.3.expense_cents', 10_000)
            ->assertJsonPath('data.budget.usage.status', 'warning')
            ->assertJsonPath('data.recent_transactions.0.description', 'Snacks');
    }

    public function test_csv_export_respects_filters_and_neutralizes_formulas(): void
    {
        $this->record($this->food, 1_205, '2026-02-15', '=HYPERLINK("http://evil.test")');

        $response = $this->get('/api/v1/transactions/export?type=expense&date_from=2026-02-10&date_to=2026-02-27')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $lines = explode("\n", trim($response->streamedContent()));

        $this->assertSame("\xEF\xBB\xBFDate,Type,Category,Description,Amount,Currency", $lines[0]);
        $this->assertSame('2026-02-15,expense,Food,"\'=HYPERLINK(""http://evil.test"")",12.05,USD', $lines[1]);
        $this->assertSame('2026-02-14,expense,Food,Dinner,200.00,USD', $lines[2]);
        $this->assertCount(3, $lines);
    }
}
