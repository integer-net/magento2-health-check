<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Exception;
use Magento\Framework\App\Cache\Frontend\Factory;
use Magento\Framework\Config\ConfigOptionsListConstants;
use RuntimeException;
use Zend_Cache_Backend_Interface;

/**
 * @throws RuntimeException
 */
function assertCacheConfigurationsAreValid(Container $container): void
{
    $container->results->startCheck(Configuration::CHECK_CACHE, 'configuration');
    $container->results->startCheck(Configuration::CHECK_CACHE, 'no_configuration');

    if (!$container->config->isCheckEnabled(Configuration::CHECK_CACHE)) {
        $container->results->markAsSkipped(Configuration::CHECK_CACHE, 'configuration');
        return;
    }

    $cacheConfigs = $container->getEnvConfig(ConfigOptionsListConstants::KEY_CACHE_FRONTEND);
    if (!is_array($cacheConfigs)) {
        $container->results->addWarning(Configuration::CHECK_CACHE, 'no_configuration');
        return;
    }

    /** @var array{caches: list<string>|null} $checkConfig */
    $checkConfig = $container->config->getCheckConfiguration(Configuration::CHECK_CACHE);
    $cachesToCheck = $checkConfig['caches'];

    foreach ($cacheConfigs as $cacheName => $cacheConfig) {
        $container->results->startCheck(Configuration::CHECK_CACHE, "configuration::{$cacheName}");

        if ($cachesToCheck !== null && !in_array($cacheName, $cachesToCheck, true)) {
            $container->results->markAsSkipped(Configuration::CHECK_CACHE, "configuration::{$cacheName}");
            continue;
        }

        // allow config if only available "id_prefix"
        if (count($cacheConfig) === 1 && isset($cacheConfig['id_prefix'])) {
            $container->results->markAsSkipped(Configuration::CHECK_CACHE, "configuration::{$cacheName}");
            continue;
        }

        if (!isset($cacheConfig[ConfigOptionsListConstants::CONFIG_PATH_BACKEND], $cacheConfig[ConfigOptionsListConstants::CONFIG_PATH_BACKEND_OPTIONS])) {
            throw new RuntimeException("Cache configuration '{$cacheName}' is invalid");
        }

        $container->results->addResult(Configuration::CHECK_CACHE, "configuration::{$cacheName}");
    }
}

/**
 * @throws RuntimeException
 */
function assertCacheBackendsAreAvailable(Container $container): void
{
    $container->results->startCheck(Configuration::CHECK_CACHE, 'backend');
    if (!$container->config->isCheckEnabled(Configuration::CHECK_CACHE)) {
        $container->results->markAsSkipped(Configuration::CHECK_CACHE, 'backend');
        return;
    }

    $cacheConfigs = $container->getEnvConfig(ConfigOptionsListConstants::KEY_CACHE_FRONTEND);

    if (!is_array($cacheConfigs)) {
        return;
    }

    /** @var array{caches: list<string>|null} $checkConfig */
    $checkConfig = $container->config->getCheckConfiguration(Configuration::CHECK_CACHE);
    $cachesToCheck = $checkConfig['caches'];

    foreach ($cacheConfigs as $cacheName => $cacheConfig) {
        $container->results->startCheck(Configuration::CHECK_CACHE, "backend::{$cacheName}");
        if ($cachesToCheck !== null && !in_array($cacheName, $cachesToCheck, true)) {
            $container->results->markAsSkipped(Configuration::CHECK_CACHE, "backend::{$cacheName}");
            continue;
        }

        try {
            $cacheFrontendFactory = $container->get(Factory::class);

            /** @var Zend_Cache_Backend_Interface $backend */
            $backend = $cacheFrontendFactory->create($cacheConfig);
            $backend->test('test_cache_id');

            $container->results->addResult(Configuration::CHECK_CACHE, "backend::{$cacheName}");
        } catch (Exception) {
            throw new RuntimeException("Cache backend for connection '{$cacheName}' is not available");
        }
    }
}
