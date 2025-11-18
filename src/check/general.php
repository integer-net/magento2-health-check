<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Magento\Deploy\Model\DeploymentConfig\ChangeDetector;
use Magento\Framework\App\State;
use RuntimeException;

function assertDeploymentConfigIsAvailable(Container $container): void
{
    $container->results->startCheck(Configuration::CHECK_DEPLOYMENT_CONFIG);

    try {
        $isAvailable = $container->deploymentConfig->isAvailable();
    } catch (\Exception) {
        $isAvailable = false;
    }

    if (!$isAvailable) {
        throw new RuntimeException("Deployment configuration is not available.");
    }
    $container->results->addResult(Configuration::CHECK_DEPLOYMENT_CONFIG);
}

function assertProductionMode(Container $container): void
{
    $container->results->startCheck(Configuration::CHECK_PRODUCTION_MODE);

    if (!$container->config->isCheckEnabled(Configuration::CHECK_PRODUCTION_MODE)) {
        $container->results->markAsSkipped(Configuration::CHECK_PRODUCTION_MODE);
        return;
    }

    /** @var $appState State */
    $appState = $container->objectManager->get(State::class);
    $mode = $appState->getMode();

    if ($mode !== State::MODE_PRODUCTION) {
        throw new RuntimeException("System is not in production mode. Current Mode: {$mode}");
    }
    $container->results->addResult(Configuration::CHECK_PRODUCTION_MODE, $mode);
}

function assertAppConfigIsUpToDate(Container $container): void
{
    $container->results->startCheck(Configuration::CHECK_APP_CONFIG_STATUS);

    if (!$container->config->isCheckEnabled(Configuration::CHECK_APP_CONFIG_STATUS)) {
        $container->results->markAsSkipped(Configuration::CHECK_APP_CONFIG_STATUS);
        return;
    }

    $configChangeDetector = $container->get(ChangeDetector::class);

    if (!$configChangeDetector->hasChanges()) {
        $container->results->addResult(Configuration::CHECK_APP_CONFIG_STATUS);
        return;
    }

    if (!$container->getEnvConfig('deployment/blue_green/enabled')) {
        $container->results->addWarning(Configuration::CHECK_APP_CONFIG_STATUS);
    }

    throw new RuntimeException('App configuration is not up to date.');
}
