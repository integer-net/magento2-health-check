<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Magento\Elasticsearch\Model\Adapter\Elasticsearch;
use Magento\Framework\Exception\LocalizedException;
use Magento\Search\Model\EngineResolver;
use RuntimeException;
use Smile\ElasticsuiteCore\Api\Index\IndexOperationInterface;
use function sprintf;

const SUPPORTED_SEARCH_ENGINES = [
    'elasticsearch5',
    'elasticsearch7',
    'opensearch',
    'elasticsuite',
];

function assertSearchEngineIsAvailable(Container $container): void
{
    $container->results->startCheck(Configuration::CHECK_SEARCH_ENGINE);
    if (!$container->config->isCheckEnabled(Configuration::CHECK_SEARCH_ENGINE)) {
        $container->results->markAsSkipped(Configuration::CHECK_SEARCH_ENGINE);
        return;
    }

    $searchEngine = $container->get(EngineResolver::class)->getCurrentSearchEngine();
    if (!in_array($searchEngine, SUPPORTED_SEARCH_ENGINES, true)) {
        throw new RuntimeException("Search engine '{$searchEngine}' is not supported.");
    }

    try {
        $container->results->startCheck(Configuration::CHECK_SEARCH_ENGINE, "engine::{$searchEngine}");
        $pingResult = $searchEngine === 'elasticsuite'
            ? $container->get(IndexOperationInterface::class)->isAvailable()
            : $container->get(Elasticsearch::class)->ping();

        $pingResult = filter_var($pingResult, FILTER_VALIDATE_BOOLEAN);
        if  (!$pingResult) {
            throw new RuntimeException('Search engine is not available');
        }

        $container->results->addResult(Configuration::CHECK_SEARCH_ENGINE, "engine::{$searchEngine}");
    } catch (LocalizedException $e) {
        throw new RuntimeException('Search engine is not available', previous: $e);
    }
}

/**
 * @throw RuntimeException
 */
function getSearchEngineSupported(Container $container): void
{
    $searchEngine = $container->get(EngineResolver::class)->getCurrentSearchEngine();

    if (!in_array($searchEngine, SUPPORTED_SEARCH_ENGINES, true)) {
        throw new RuntimeException(sprintf('Search engine "%s" is not supported.', $searchEngine));
    }

}
