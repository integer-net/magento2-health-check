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
    $databaseConfigurations = $container->getConfig(ConfigOptionsListConstants::CONFIG_PATH_DB_CONNECTIONS);

    foreach ($databaseConfigurations as $connectionName => $connectionData) {
        try {
            $container->create(
                Mysql::class,
                ['config' => $connectionData]
            )->getConnection();

            $container->results->addResult('database', $connectionName);
        } catch (Exception $e) {
            throw new RuntimeException("Could not connect to database '{$connectionName}'", previous: $e);
        }
    }
}
