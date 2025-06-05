<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use DateTimeImmutable;
use DateTimeZone;

class Results
{
    /**
     * @var list<array{name: string, step: string, time: string|null}>
     */
    private array $results = [];

    private readonly DateTimeZone $timezone;

    public function __construct(
        string $timezone,
    ) {
        $this->timezone = new DateTimeZone($timezone);
    }

    public function addResult(string $name, string $step = ''): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $this->results[] = [
            'name' => $name,
            'step' => $step,
            'time' => (new DateTimeImmutable(timezone: $this->timezone))->format(DATE_ATOM),
        ];
    }

    public function markAsSkipped(string $name, string $step = ''): void
    {
        $this->results[] = [
            'name' => $name,
            'step' => $step,
            'time' => null,
        ];
    }

    /**
     * @return list<array{name: string, step: string, time: string|null}>
     */
    public function getResults(): array
    {
        return $this->results;
    }
}
