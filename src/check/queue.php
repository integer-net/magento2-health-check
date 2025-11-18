<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;


use Exception;
use Magento\Framework\Amqp\Config;
use RuntimeException;

/**
 * @throws RuntimeException
 */
function assertQueueBackendIsAvailable(Container $container): void
{
    $container->results->startCheck(Configuration::CHECK_QUEUE_BACKEND);
    if (!$container->config->isCheckEnabled(Configuration::CHECK_QUEUE_BACKEND)) {
        $container->results->markAsSkipped(Configuration::CHECK_QUEUE_BACKEND);
        return;
    }

    if (!isAmqpBackend($container)) {
        $container->results->markAsSkipped(Configuration::CHECK_QUEUE_BACKEND);
        return;
    }

    $container->results->startCheck(Configuration::CHECK_QUEUE_BACKEND, 'amqp');

    try {
        $container->get(Config::class)->getChannel();
    } catch (Exception $e) {
        throw new RuntimeException('Could not connect to AMQP server', previous: $e);
    }

    $container->results->addResult(Configuration::CHECK_QUEUE_BACKEND, 'amqp');
}

/**
 * @throws RuntimeException
 */
function isAmqpBackend(Container $container): bool
{
    $defaultConnection = $container->getEnvConfig('queue/default_connection');
    if (is_string($defaultConnection)) {
        return $defaultConnection === 'amqp';
    }

    $amqpConfig = $container->getEnvConfig('queue/amqp');

    return is_array($amqpConfig)
        && isset($amqpConfig['host'], $amqpConfig['port']);
}
