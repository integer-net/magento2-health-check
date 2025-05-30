<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Exception;
use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\ObjectManagerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * @return array{
 *     objectManager: ObjectManagerInterface,
 *     deploymentConfig: DeploymentConfig,
 *     logger: LoggerInterface,
 * }
 *
 * @throws RuntimeException
 */
function bootstrap(Results $results): array
{
    try {
        require __DIR__ . '/../../app/bootstrap.php';

        $objectManagerFactory = Bootstrap::createObjectManagerFactory(BP, []);
        $objectManager = $objectManagerFactory->create([]);

        /** @var DeploymentConfig $deploymentConfig */
        $deploymentConfig = $objectManager->get(DeploymentConfig::class);

        /** @var LoggerInterface $logger */
        $logger = $objectManager->get(LoggerInterface::class);

        $results->addResult('bootstrap');

        return [
            'objectManager' => $objectManager,
            'deploymentConfig' => $deploymentConfig,
            'logger' => $logger,
        ];
    } catch (Exception $e) {
        throw new RuntimeException('Bootstrap failed', previous: $e);
    }
}

function fatalErrorHandler(): void
{
    $error = error_get_last();
    if ($error !== null && $error['type'] === E_ERROR) {
        http_response_code(500);
    }
}

