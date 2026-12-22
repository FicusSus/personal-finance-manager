<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/** An inclusive range of calendar days. */
final readonly class DateRange
{
    private function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    /** @param string $month Month in YYYY-MM format */
    public static function month(string $month): self
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);

        return new self($start, $start->endOfMonth()->startOfDay());
    }

    public static function year(int $year): self
    {
        $start = CarbonImmutable::create($year, 1, 1);

        return new self($start, $start->endOfYear()->startOfDay());
    }

    /** The given month preceded by enough months to make $months in total. */
    public static function monthsEndingAt(string $month, int $months): self
    {
        $last = self::month($month);

        return new self($last->from->subMonths($months - 1), $last->to);
    }

    /** @return array{string, string} */
    public function toDates(): array
    {
        return [$this->from->toDateString(), $this->to->toDateString()];
    }
}
