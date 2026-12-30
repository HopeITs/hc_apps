<?php

namespace App\Support;

use Carbon\CarbonImmutable as Date;

/** A run of whole months on the board: its name, and the ready choices of the filter. */
class Months
{
    public const NAMES = ['كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];

    public const FIRST_YEAR = 2018;

    private function __construct(public readonly Date $from, public readonly Date $to) {}

    /** Any order is accepted, and nothing before the first project or after this month. Null when it is not a month. */
    public static function read(mixed $from, mixed $to): ?self
    {
        $month = fn ($v) => is_string($v) && preg_match('/^(20\d\d)-(0[1-9]|1[0-2])$/', $v) ? Date::createFromFormat('!Y-m', $v) : null;
        [$a, $b] = [$month($from), $month($to)];
        if (! $a || ! $b) {
            return null;
        }
        [$a, $b] = $a > $b ? [$b, $a] : [$a, $b];
        $first = Date::create(self::FIRST_YEAR);
        $now = Date::now()->startOfMonth();
        // The whole of this year may be asked for before it ends.
        $last = $b->month === 12 && $b->year === $now->year ? $b : $now;

        return new self($a->max($first)->min($last), $b->max($first)->min($last));
    }

    public static function year(int $year): self
    {
        return new self(Date::create($year), Date::create($year, 12));
    }

    /** The ready choices, counted from the last complete month in the data rather than from today's date. */
    public static function choices(int $year, string $lastDay): array
    {
        $end = Date::parse($lastDay);
        $month = ($end->isLastOfMonth() ? $end : $end->subMonthNoOverflow())->startOfMonth();

        return ['' => self::year($year), 'before' => self::year($year - 1), 'quarter' => new self($month->subMonths(2), $month), 'month' => new self($month, $month)];
    }

    public function is(self $other): bool
    {
        return $this->query() === $other->query();
    }

    /** More than a year overlaps with the same months a year earlier, so the two are not compared. */
    public function isLong(): bool
    {
        return $this->from->addMonths(12) <= $this->to;
    }

    public function query(): array
    {
        return ['from' => $this->from->format('Y-m'), 'to' => $this->to->format('Y-m')];
    }

    /** "2026", "أيار 2026", "آذار – أيار 2026" or "تشرين الثاني 2025 – شباط 2026". $back: the same months, that many years earlier. */
    public function name(int $back = 0): string
    {
        $month = fn (Date $d) => __(self::NAMES[$d->month - 1]);
        [$a, $b] = [$this->from->year - $back, $this->to->year - $back];
        if ($this->from->month === 1 && $this->to->month === 12) {
            return $a === $b ? "$a" : "$a – $b";
        }
        if ($this->from->equalTo($this->to)) {
            return $month($this->to)." $b";
        }

        return $month($this->from).($a === $b ? '' : " $a").' – '.$month($this->to)." $b";
    }
}
