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
     * @var list<array{name: string, step: string, time: string|null, duration: float}>
     */
    private array $results = [];

    /**
     * @var array<string, int>
     */
    private array $durations = [];

    private readonly DateTimeZone $timezone;

    public function __construct(string $timezone)
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $this->timezone  = new DateTimeZone($timezone);
    }

    public function startCheck(string $name, string $step = ''): void
    {
        $this->durations[$this->getTimerHashKey($name, $step)] = $this->getTimeInMicroseconds();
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

    private function getTimerHashKey(string $name, string $step): string
    {
        return hash('sha256', $name . $step);
    }

    private function getDuration(string $name, string $step = ''): float
    {
        $key = $this->getTimerHashKey($name, $step);

        $duration = isset($this->durations[$key])
            ? ($this->getTimeInMicroseconds() - $this->durations[$key])
            : 0;

        return (float)number_format($duration / 1000, 2);
    }

    private function getTimeInMicroseconds(): int
    {
        return (int)(new DateTimeImmutable())->format('u');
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
            'status'   => $status,
            'name'     => $name,
            'step'     => $step,
            'time'     => (new DateTimeImmutable(timezone: $this->timezone))->format(DATE_ATOM),
            'duration' => $this->getDuration($name, $step),
        ];
    }

    /**
     * @return list<array{name: string, step: string, time: string|null, duration: float}>
     */
    public function getResults(): array
    {
        return $this->results;
    }
}
