<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Exception;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Ddl\Trigger;
use Magento\Framework\Indexer\IndexerInterface;
use Magento\Framework\Mview\View\SubscriptionFactory;
use Magento\Framework\Mview\View\SubscriptionInterface;
use Magento\Framework\Mview\ViewInterface;
use Magento\Indexer\Model\Indexer\Collection;
use Magento\Indexer\Model\Indexer\CollectionFactory;
use RuntimeException;

/**
 * @throws RuntimeException
 */
function assertTriggersExistForAllIndexers(Container $container): void
{
    $container->results->startCheck(Configuration::CHECK_INDEXER);
    if (!$container->config->isCheckEnabled(Configuration::CHECK_INDEXER)) {
        $container->results->markAsSkipped(Configuration::CHECK_INDEXER);
        return;
    }

    /** @var ResourceConnection $resourceConnection */
    $resourceConnection = $container->get(ResourceConnection::class);
    $connection = $resourceConnection->getConnection();

    try {
        $indexers = getIndexers($container);
    } catch (Exception $e) {
        throw new RuntimeException('Could not get indexers', previous: $e);
    }

    /** @var array{triggers: list<string>|null} $checkConfig */
    $checkConfig = $container->config->getCheckConfiguration(Configuration::CHECK_INDEXER);
    $indexersToCheck = $checkConfig['triggers'] ?? null;

    foreach ($indexers as $indexer) {
        $container->results->startCheck(Configuration::CHECK_INDEXER, "triggers::{$indexer->getId()}");
        if ($indexersToCheck !== null && !in_array($indexer->getId(), $indexersToCheck, true)) {
            $container->results->markAsSkipped(Configuration::CHECK_INDEXER, "triggers::{$indexer->getId()}");
            continue;
        }

        assertTriggersExistForIndexer($container, $resourceConnection, $connection, $indexer);
        $container->results->addResult(Configuration::CHECK_INDEXER, "triggers::{$indexer->getId()}");
    }
}

/**
 * @throws RuntimeException
 */
function assertTriggersExistForIndexer(
    Container $container,
    ResourceConnection $resourceConnection,
    AdapterInterface $connection,
    IndexerInterface $indexer,
): void {
    if (!$indexer->isScheduled()) {
        return;
    }

    $view = $indexer->getView();
    if (!$view instanceof ViewInterface) {
        return;
    }

    assertChangelogTableExists($resourceConnection, $connection, $view);

    foreach ($view->getSubscriptions() as $subscriptionConfig) {
        $subscription = createSubscriptionInstance($container, $view, $subscriptionConfig);

        foreach (Trigger::getListOfEvents() as $event) {
            assertTriggerExists($resourceConnection, $connection, $subscription, $view, $event);
        }
    }
}

/**
 * @return list<string>
 */
function getAllTriggersInDatabase(AdapterInterface $connection): array
{
    global $allTriggersInDatabase;

    if ($allTriggersInDatabase === null) {
        $allTriggersInDatabase = $connection->fetchCol(
            'SELECT trigger_name FROM information_schema.triggers WHERE trigger_schema = DATABASE()'
        );
    }

    return $allTriggersInDatabase;
}


/**
 * @throws RuntimeException
 */
function assertTriggerExists(
    ResourceConnection $resourceConnection,
    AdapterInterface $connection,
    SubscriptionInterface $subscription,
    ViewInterface $view,
    string $event,
): void {
    $triggerName = $resourceConnection->getTriggerName(
        $resourceConnection->getTableName($subscription->getTableName()),
        Trigger::TIME_AFTER,
        $event
    );

    $triggerName = strtolower($triggerName);
    $allTriggers = getAllTriggersInDatabase($connection);
    if (!is_array($allTriggers)) {
        throw new RuntimeException('Could not read triggers from database');
    }

    if (!in_array($triggerName, $allTriggers, true)) {
        throw new RuntimeException("Trigger '{$triggerName}' for view '{$view->getId()}' does not exist");
    }
}

/**
 * @throws RuntimeException
 */
function assertChangelogTableExists(
    ResourceConnection $resourceConnection,
    AdapterInterface $connection,
    ViewInterface $view,
): void {
    $changelog = $view->getChangelog();
    $changelogTable = $resourceConnection->getTableName($changelog->getName());

    if (!$connection->isTableExists($changelogTable)) {
        throw new RuntimeException("Changelog '{$changelogTable}' for view '{$view->getId()}' does not exist");
    }
}

/**
 * @return list<IndexerInterface>
 *
 * @throws Exception
 */
function getIndexers(Container $container): array
{
    $indexerCollectionFactory = $container->get(CollectionFactory::class);

    /** @var Collection $indexerCollection */
    $indexerCollection = $indexerCollectionFactory->create();

    return $indexerCollection->getItems();
}

function createSubscriptionInstance(
    Container $container,
    ViewInterface $view,
    array $subscriptionConfig,
): SubscriptionInterface {
    return $container->get(SubscriptionFactory::class)->create(
        [
            'view'              => $view,
            'tableName'         => $subscriptionConfig['name'],
            'columnName'        => $subscriptionConfig['column'],
            'subscriptionModel' => !empty($subscriptionConfig['subscription_model'])
                ? $subscriptionConfig['subscription_model']
                : SubscriptionFactory::INSTANCE_NAME,
        ]
    );
}
