<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use RuntimeException;
use function http_response_code;
use function json_encode;
use function printf;

require_once __DIR__ . '/check/Configuration.php';
require_once __DIR__ . '/check/Results.php';
require_once __DIR__ . '/check/Container.php';
require_once __DIR__ . '/check/functions.php';
require_once __DIR__ . '/check/general.php';
require_once __DIR__ . '/check/database.php';
require_once __DIR__ . '/check/cache.php';
require_once __DIR__ . '/check/indexer.php';
require_once __DIR__ . '/check/cronjobs.php';

register_shutdown_function(fatalErrorHandler(...));

$isCli = PHP_SAPI === 'cli';

try {
    $container = bootstrap();
} catch (RuntimeException $e) {
    echo $e->getMessage() . PHP_EOL;
    if ($e->getPrevious() !== null) {
        echo $e->getPrevious()->getMessage() . PHP_EOL;
    }

    (!$isCli) && http_response_code(500);
    exit(1);
}

try {
    assertProductionMode($container);

    # Database
    assertDatabasesAreAvailable($container);

    # Cache
    assertCacheConfigurationsAreValid($container);
    assertCacheBackendsAreAvailable($container);

    # Indexer
    assertTriggersExistForAllIndexers($container);

    # Cron
    assertCronjobsAreRunning($container);
} catch (RuntimeException $e) {
    $container->logger->critical($e->getMessage());
    if ($e->getPrevious() !== null) {
        $container->logger->error($e->getPrevious()->getMessage());
    }

    (!$isCli) && http_response_code(500);
    if ($container->config->getOutputFormat() === Configuration::FORMAT_PLAIN) {
        (!$isCli) && header('Content-Type: text/plain');
        echo $e->getMessage() . " ({$e->getMessage()})";
    } else if ($container->config->getOutputFormat() === Configuration::FORMAT_JSON) {
        (!$isCli) && header('Content-Type: application/json');
        /** @noinspection PhpUnhandledExceptionInspection */
        echo json_encode(
            ['error' => $e->getMessage(), 'previous' => $e->getPrevious()?->getMessage()],
            JSON_THROW_ON_ERROR
        );
    }
    exit(1);
}

(!$isCli) && http_response_code(200);
if ($container->config->getOutputFormat() === Configuration::FORMAT_PLAIN) {
    (!$isCli) && header('Content-Type: text/plain');
    foreach ($container->results->getResults() as $result) {
        printf(
            "%s[%s]: %s\n",
            $result['name'],
            $result['step'],
            $result['time'] ?? 'skipped',
        );
    }

} else if ($container->config->getOutputFormat() === Configuration::FORMAT_JSON) {
    (!$isCli) && header('Content-Type: application/json');
    /** @noinspection PhpUnhandledExceptionInspection */
    echo json_encode($container->results->getResults(), JSON_THROW_ON_ERROR);
}

