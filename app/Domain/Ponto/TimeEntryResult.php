<?php

namespace App\Domain\Ponto;

use App\Models\Ponto\TimeEntry;

final readonly class TimeEntryResult
{
    private function __construct(
        public bool $recorded,
        public string $reason,
        public ?TimeEntry $timeEntry,
        public bool $blocked,
    ) {}

    public static function recorded(TimeEntry $timeEntry): self
    {
        return new self(true, 'recorded', $timeEntry, false);
    }

    public static function rejected(string $reason, bool $blocked = false): self
    {
        return new self(false, $reason, null, $blocked);
    }

    public static function blocked(): self
    {
        return new self(false, 'blocked', null, true);
    }
}
