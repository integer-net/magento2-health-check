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
    $cacheConfigs = $container->getConfig(ConfigOptionsListConstants::KEY_CACHE_FRONTEND);

    if (!is_array($cacheConfigs)) {
        $container->results->addResult('cache', 'No cache configuration');
        return;
    }

    foreach ($cacheConfigs as $cacheName => $cacheConfig) {
        // allow config if only available "id_prefix"
        if (count($cacheConfig) === 1 && isset($cacheConfig['id_prefix'])) {
            continue;
        }

        if (!isset($cacheConfig[ConfigOptionsListConstants::CONFIG_PATH_BACKEND], $cacheConfig[ConfigOptionsListConstants::CONFIG_PATH_BACKEND_OPTIONS])) {
            throw new RuntimeException("Cache configuration '{$cacheName}' is invalid");
        }

        $container->results->addResult('cache', "{$cacheName} configuration");
    }
}

/**
 * @throws RuntimeException
 */
function assertCacheBackendsAreAvailable(Container $container): void
{
    $cacheConfigs = $container->getConfig(ConfigOptionsListConstants::KEY_CACHE_FRONTEND);

    if (!is_array($cacheConfigs)) {
        return;
    }
    foreach ($cacheConfigs as $cacheName => $cacheConfig) {
        try {
            $cacheFrontendFactory = $container->get(Factory::class);

            /** @var Zend_Cache_Backend_Interface $backend */
            $backend = $cacheFrontendFactory->create($cacheConfig);
            $backend->test('test_cache_id');

            $container->results->addResult('cache', "{$cacheName} backend");
        } catch (Exception) {
            throw new RuntimeException("Cache backend for connection '{$cacheName}' is not available");
        }
    }
}
