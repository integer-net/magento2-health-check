<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Magento\Framework\App\State;

function assertProductionMode(Container $container): void
{
    if (!$container->config->isCheckEnabled(Configuration::CHECK_PRODUCTION_MODE)) {
        $container->results->markAsSkipped(Configuration::CHECK_PRODUCTION_MODE);
        return;
    }

    /** @var $appState State */
    $appState = $container->objectManager->get(State::class);
    $mode = $appState->getMode();

    if ($mode !== State::MODE_PRODUCTION) {
        throw new \RuntimeException("System is not in production mode. Current Mode: {$mode}");
    }
    $container->results->addResult('mode', $mode);
}
