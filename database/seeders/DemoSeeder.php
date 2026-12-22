<?php

namespace Database\Seeders;

use App\Actions\RegisterUser;
use App\Actions\SaveBudget;
use App\Enums\Currency;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;

/** Creates a demo account with a year of believable, reproducible history. */
class DemoSeeder extends Seeder
{
    public const string EMAIL = 'demo@example.com';

    public const string PASSWORD = 'demo-password1';

    private const int MONTHS = 14;

    /** Recurring entries: category => [day, minimum cents, maximum cents, description]. */
    private const array MONTHLY = [
        'Salary' => [1, 420_000, 420_000, 'Monthly salary'],
        'Housing' => [2, 125_000, 125_000, 'Apartment rent'],
        'Utilities' => [8, 9_500, 17_800, 'Electricity and internet'],
    ];

    /** Irregular entries: category => [minimum per month, maximum per month, minimum cents, maximum cents, descriptions]. */
    private const array OCCASIONAL = [
        'Freelance' => [0, 2, 25_000, 90_000, ['Landing page project', 'Code review retainer', 'Website maintenance']],
        'Groceries' => [7, 10, 1_800, 9_600, ['Weekly groceries', 'Farmers market', 'Bakery', 'Supermarket']],
        'Transport' => [4, 7, 250, 5_200, ['Fuel', 'Train ticket', 'City transport', 'Parking']],
        'Dining out' => [3, 7, 900, 6_800, ['Lunch with colleagues', 'Coffee', 'Dinner', 'Pizza night']],
        'Entertainment' => [1, 4, 1_099, 6_500, ['Cinema tickets', 'Streaming subscription', 'Concert', 'Video game']],
        'Health' => [0, 2, 1_500, 12_000, ['Pharmacy', 'Dentist', 'Gym membership']],
        'Shopping' => [1, 3, 2_500, 18_000, ['Clothes', 'Home goods', 'Books', 'Headphones']],
    ];

    /** Category limits of the demo budgets, in cents. */
    private const array LIMITS = [
        'Groceries' => 60_000,
        'Shopping' => 30_000,
        'Dining out' => 25_000,
        'Transport' => 20_000,
        'Utilities' => 18_000,
        'Entertainment' => 12_000,
    ];

    private Randomizer $random;

    public function run(RegisterUser $registerUser, SaveBudget $saveBudget): void
    {
        if (User::where('email', self::EMAIL)->exists()) {
            $this->command->info('The demo account already exists.');

            return;
        }

        $this->random = new Randomizer(new Mt19937(2026));

        DB::transaction(function () use ($registerUser, $saveBudget): void {
            $user = $registerUser->handle([
                'name' => 'Alex Demo',
                'email' => self::EMAIL,
                'password' => self::PASSWORD,
                'currency' => Currency::USD->value,
            ]);

            $firstMonth = CarbonImmutable::today()->startOfMonth()->subMonths(self::MONTHS - 1);

            for ($i = 0; $i < self::MONTHS; $i++) {
                $this->seedMonth($user, $firstMonth->addMonths($i));
            }

            foreach ([2, 1, 0] as $monthsAgo) {
                $this->seedBudget($user, $saveBudget, CarbonImmutable::today()->startOfMonth()->subMonths($monthsAgo));
            }
        });

        $this->command->info('Demo account: '.self::EMAIL.' / '.self::PASSWORD);
    }

    private function seedMonth(User $user, CarbonImmutable $month): void
    {
        $entries = [];

        foreach (self::MONTHLY as $category => [$day, $min, $max, $description]) {
            $entries[] = [$category, $day, $this->random->getInt($min, $max), $description];
        }

        foreach (self::OCCASIONAL as $category => [$fewest, $most, $min, $max, $descriptions]) {
            for ($count = $this->random->getInt($fewest, $most); $count > 0; $count--) {
                $entries[] = [
                    $category,
                    $this->random->getInt(1, $month->daysInMonth),
                    $this->random->getInt($min, $max),
                    $descriptions[$this->random->getInt(0, count($descriptions) - 1)],
                ];
            }
        }

        $categories = $user->categories()->get()->keyBy('name');

        foreach ($entries as [$name, $day, $amount, $description]) {
            $date = $month->setDay($day);

            if ($date->isFuture()) {
                continue;
            }

            $user->transactions()->create([
                'category_id' => $categories[$name]->id,
                'type' => $categories[$name]->type,
                'amount_cents' => $amount,
                'description' => $description,
                'occurred_on' => $date->toDateString(),
            ]);
        }
    }

    private function seedBudget(User $user, SaveBudget $saveBudget, CarbonImmutable $month): void
    {
        $ids = $user->categories()->whereIn('name', array_keys(self::LIMITS))->pluck('id', 'name');
        $limits = [];

        foreach (self::LIMITS as $name => $cents) {
            $limits[] = ['category_id' => $ids[$name], 'limit_cents' => $cents];
        }

        $saveBudget->handle(
            $user->budgets()->make(),
            ['month' => $month->toDateString(), 'limit_cents' => 300_000, 'alert_threshold' => 80],
            $limits,
        );
    }
}
