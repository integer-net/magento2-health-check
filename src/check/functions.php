<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Exception;
use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\DeploymentConfig;
use Psr\Log\LoggerInterface;
use RuntimeException;
use function file_exists;

/**
 * @throws RuntimeException
 */
function bootstrap(): Container
{
    try {
        require __DIR__ . '/../../app/bootstrap.php';

        /** @var Configuration $configuration */
        $configuration = require file_exists(__DIR__ . '/config.php')
            ? __DIR__ . '/config.php'
            : __DIR__ . '/config.dist.php';

        $objectManagerFactory = Bootstrap::createObjectManagerFactory(BP, []);
        $objectManager = $objectManagerFactory->create([]);

        /** @var DeploymentConfig $deploymentConfig */
        $deploymentConfig = $objectManager->get(DeploymentConfig::class);

        /** @var LoggerInterface $logger */
        $logger = $objectManager->get(LoggerInterface::class);

        $results = new Results($configuration->getTimezone());
        $results->addResult(Configuration::CHECK_BOOTSTRAP);

        return new Container(
            $configuration,
            $objectManager,
            $deploymentConfig,
            $logger,
            $results,
        );
    } catch (Exception $e) {
        throw new RuntimeException('Bootstrap failed', previous: $e);
    }
}

function fatalErrorHandler(): void
{
    $error = error_get_last();
    if ($error !== null && $error['type'] === E_ERROR) {
        echo $error['message'] ?? 'Unknown error';
        http_response_code(500);
    }
}

