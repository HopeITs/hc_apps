<?php

namespace App\Support;

/** The year of the stored figures, for the texts on the pages. tools/metrics/period.py decides it. */
class ReportYear
{
    public function __construct(private object $figures) {}

    public function now(): int
    {
        return $this->figures->year;
    }

    public function before(): int
    {
        return $this->figures->year - 1;
    }

    /** The last day in a program's figures: micro, relief or sz. */
    public function day(string $program): string
    {
        [$year, $month, $day] = array_map('intval', explode('-', $this->figures->asOf->$program));

        return "$day ".__(Months::NAMES[$month - 1])." $year";
    }
}
