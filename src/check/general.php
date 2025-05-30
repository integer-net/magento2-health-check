<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\State;

function assertProductionMode(Container $container): void
{
    /** @var $appState State */
    $appState = $container->objectManager->get(State::class);
    $mode = $appState->getMode();

    $allowDeveloperMode = filter_var(
        $container->get(RequestInterface::class)->getParam('allowDeveloperMode', false),
        FILTER_VALIDATE_BOOLEAN
    );

    if ($mode !== State::MODE_PRODUCTION && !($allowDeveloperMode && $mode === State::MODE_DEVELOPER)) {
        throw new \RuntimeException("System is not in production mode. Current Mode: {$mode}");
    }
    $container->results->addResult('mode', $mode);
}
