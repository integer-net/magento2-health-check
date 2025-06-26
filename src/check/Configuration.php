<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use RuntimeException;

class Configuration
{
    public const FORMAT_PLAIN = 'plain';
    public const FORMAT_JSON  = 'json';

    // Mandatory checks, can't be disabled
    public const CHECK_BOOTSTRAP         = 'bootstrap';
    public const CHECK_DEPLOYMENT_CONFIG = 'deployment_config';

    // Optional checks, can be disabled
    public const CHECK_PRODUCTION_MODE   = 'production_mode';
    public const CHECK_APP_CONFIG_STATUS = 'app_config_status';
    public const CHECK_DATABASE          = 'database';
    public const CHECK_CACHE             = 'cache';
    public const CHECK_INDEXER           = 'indexer';
    public const CHECK_CRONJOBS          = 'cronjobs';
    public const CHECK_SEARCH_ENGINE     = 'search_engine';
    public const CHECK_QUEUE_BACKEND     = 'queue_backend';

    private string $timezone = 'Europe/Berlin';
    private string $outputFormat = self::FORMAT_PLAIN;

    public function setTimezone(string $timezone): self
    {
        $this->timezone = $timezone;

        return $this;
    }

    public function getTimezone(): string
    {
        return $this->timezone;
    }

    /**
     * @param self::FORMAT_* $format
     */
    public function setOutputFormat(string $format): self
    {
        $this->outputFormat = match ($format) {
            self::FORMAT_JSON  => self::FORMAT_JSON,
            self::FORMAT_PLAIN => self::FORMAT_PLAIN,
            default            => throw new RuntimeException("Unknown output format {$format}"),
        };

        return $this;
    }

    /**
     * @return self::FORMAT_*
     */
    public function getOutputFormat(): string
    {
        $envOutputFormat = getenv('HEALTHCHECK_OUTPUT_FORMAT');
        if (is_string($envOutputFormat)) {
            $this->setOutputFormat(strtolower($envOutputFormat));
        }

        return $this->outputFormat;
    }

    /**
     * @var array<self::CHECK_*, bool>
     */
    private array $enabledChecks = [];

    /**
     * @var array<self::CHECK_*, mixed>
     */
    private array $checkConfigurations = [];

    public function testProductionMode(bool $enabled = true): self
    {
        $this->enabledChecks[self::CHECK_PRODUCTION_MODE] = $enabled;

        return $this;
    }

    public function testAppConfigStatus(bool $enabled = true): self
    {
        $this->enabledChecks[self::CHECK_APP_CONFIG_STATUS] = $enabled;

        return $this;
    }

    /**
     * @param list<string> $connections if null, all defined connections are checked
     */
    public function testDatabaseConnections(bool $enabled = true, ?array $connections = null): self
    {
        $this->enabledChecks[self::CHECK_DATABASE] = $enabled;

        $this->checkConfigurations[self::CHECK_DATABASE] = [
            'connections' => $connections,
        ];

        return $this;
    }

    /**
     * @param list<string> $caches if null, all defined caches are checked
     */
    public function testCacheAvailability(bool $enabled = true, ?array $caches = null): self
    {
        $this->enabledChecks[self::CHECK_CACHE] = $enabled;

        $this->checkConfigurations[self::CHECK_CACHE] = [
            'caches' => $caches,
        ];

        return $this;
    }

    /**
     * @param list<string> $indexers if null, all triggers for all indexers in 'schedule' mode are checked
     */
    public function testIndexerTriggersExist(bool $enabled = true, ?array $indexers = null): self
    {
        $this->enabledChecks[self::CHECK_INDEXER] = $enabled;

        $this->checkConfigurations[self::CHECK_INDEXER] = [
            'triggers' => $indexers,
        ];

        return $this;
    }

    /**
     * @param list<array{group: string, maxOffset: int}> $groups must be defined, otherwise no group is checked
     */
    public function testCronjobsAreRunning(bool $enabled = true, array $groups = []): self
    {
        $this->enabledChecks[self::CHECK_CRONJOBS] = $enabled;

        $this->checkConfigurations[self::CHECK_CRONJOBS] = [
            'groups' => $groups,
        ];

        return $this;
    }

    public function testSearchEngineIsAvailable(bool $enabled = true): self
    {
        $this->enabledChecks[self::CHECK_SEARCH_ENGINE] = $enabled;

        return $this;
    }

    public function testQueueBackendIsAvailable(bool $enabled = true): self
    {
        $this->enabledChecks[self::CHECK_QUEUE_BACKEND] = $enabled;

        return $this;
    }

    /**
     * @param string|self::CHECK_* $check
     *
     * @return bool
     */
    public function isCheckEnabled(string $check): bool
    {
        return $this->enabledChecks[$check] ?? false;
    }

    public function getCheckConfiguration(string $check, mixed $default = null): mixed
    {
        return $this->checkConfigurations[$check] ?? $default;
    }
}
