<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use DateTimeImmutable;
use DateTimeZone;

class Results
{
    public const STATUS_SUCCESS = 'success';
    public const STATUS_WARNING = 'warning';
    public const STATUS_SKIPPED = 'skipped';

    /**
     * @var list<array{name: string, step: string, time: string|null}>
     */
    private array $results = [];

    private readonly DateTimeZone $timezone;

    public function __construct(string $timezone)
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $this->timezone = new DateTimeZone($timezone);
    }

    public function addResult(string $name, string $step = ''): void
    {
        $this->addItem(self::STATUS_SUCCESS, $name, $step);
    }

    public function addWarning(string $name, string $step = ''): void
    {
        $this->addItem(self::STATUS_WARNING, $name, $step);
    }

    public function markAsSkipped(string $name, string $step = ''): void
    {
        $this->addItem(self::STATUS_SKIPPED, $name, $step);
    }

    /**
     * @param self::STATUS_* $status
     *
     * @noinspection PhpDocMissingThrowsInspection
     */
    private function addItem(string $status, string $name, string $step): void
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $this->results[] = [
            'status' => $status,
            'name'   => $name,
            'step'   => $step,
            'time'   => (new DateTimeImmutable(timezone: $this->timezone))->format(DATE_ATOM),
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
