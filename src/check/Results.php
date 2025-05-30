<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use DateTimeImmutable;
use DateTimeZone;

class Results
{
    /**
     * @var list<array{name: string, message: string, time: string}>
     */
    private array $results = [];

    private DateTimeZone $timezone;

    public function __construct(
        string $timezone,
    ) {
        $this->timezone = new DateTimeZone($timezone);
    }

    public function addResult(string $name, string $message = ''): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $this->results[] = [
            'name' => $name,
            'message' => $message,
            'time' => (new DateTimeImmutable(timezone: $this->timezone))->format(DATE_ATOM),
        ];
    }

    /**
     * @return list<array{name: string, message: string, time: string}>
     */
    public function getResults(): array
    {
        return $this->results;
    }
}
