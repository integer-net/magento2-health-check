<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Exception;
use Magento\Framework\Config\ConfigOptionsListConstants;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use RuntimeException;

/**
 * @throws RuntimeException
 */
function assertDatabasesAreAvailable(Container $container): void
{
    $container->results->startCheck(Configuration::CHECK_DATABASE);

    if (!$container->config->isCheckEnabled(Configuration::CHECK_DATABASE)) {
        $container->results->markAsSkipped(Configuration::CHECK_DATABASE);
        return;
    }

    /** @var array{connections: list<string>|null} $checkConfig */
    $checkConfig = $container->config->getCheckConfiguration(Configuration::CHECK_DATABASE);
    $connectionsToCheck = $checkConfig['connections'];
    $databaseConfigurations = $container->getEnvConfig(ConfigOptionsListConstants::CONFIG_PATH_DB_CONNECTIONS);

    foreach ($databaseConfigurations as $connectionName => $connectionData) {
        $container->results->startCheck(Configuration::CHECK_DATABASE, "connection::{$connectionName}");
        if ($connectionsToCheck !== null && !in_array($connectionName, $connectionsToCheck, true)) {
            $container->results->markAsSkipped(Configuration::CHECK_DATABASE, "connection::{$connectionName}");
            continue;
        }

        try {
            $container->create(
                Mysql::class,
                ['config' => $connectionData]
            )->getConnection();

            $container->results->addResult(Configuration::CHECK_DATABASE, "connection::{$connectionName}");
        } catch (Exception $e) {
            throw new RuntimeException("Could not connect to database '{$connectionName}'", previous: $e);
        }
    }
}
