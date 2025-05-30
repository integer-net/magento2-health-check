<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use RuntimeException;

require_once __DIR__ . '/check/Results.php';
require_once __DIR__ . '/check/Container.php';
require_once __DIR__ . '/check/functions.php';
require_once __DIR__ . '/check/general.php';
require_once __DIR__ . '/check/database.php';
require_once __DIR__ . '/check/cache.php';
require_once __DIR__ . '/check/indexer.php';
require_once __DIR__ . '/check/cronjobs.php';

register_shutdown_function(fatalErrorHandler(...));

try {
    $results = new Results('Europe/Berlin');

    [
        'objectManager'    => $objectManager,
        'deploymentConfig' => $deploymentConfig,
        'logger'           => $logger,
    ] = bootstrap($results);

    $container = new Container(
        $objectManager,
        $deploymentConfig,
        $logger,
        $results,
        [
            'cronjobs' => [
                ['group' => 'default', 'maxOffset' => 5],
                ['group' => 'index', 'maxOffset' => 5],
                ['group' => 'consumers', 'maxOffset' => 5],
            ]
        ]
    );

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
    if (isset($logger)) {
        $logger->critical($e->getMessage());
        $previousMessage = $e->getPrevious()?->getMessage();
        if ($previousMessage) {
            $logger->error($previousMessage);
        }
    }

    echo $e->getMessage();

    http_response_code(500);
    exit(1);
}

http_response_code(200);
foreach ($container->results->getResults() as $result) {
    $message = $result['message'] !== '' ? "[{$result['message']}]" : '';
    echo $result['name'] . $message . ': ' . $result['time'] . PHP_EOL;
}
