<?php

declare(strict_types = 1);

namespace App\Support;

use Carbon\CarbonImmutable;

final readonly class Period
{
    public function __construct(public CarbonImmutable $from, public CarbonImmutable $to) {}

    /** @return array{string, string} */
    public function dates(): array
    {
        return [$this->from->toDateString(), $this->to->toDateString()];
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    public function moments(): array
    {
        return [$this->from->startOfDay(), $this->to->endOfDay()];
    }

    public function filename(string $name): string
    {
        return "{$name}-" . implode('-a-', $this->dates()) . '.csv';
    }
}
