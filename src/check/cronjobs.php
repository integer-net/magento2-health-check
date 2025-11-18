<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Exception;
use Magento\Cron\Model\Schedule;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Config\ConfigOptionsListConstants;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\Framework\DB\Select;
use Magento\Framework\ObjectManagerInterface;
use RuntimeException;

/**
 * @throws RuntimeException
 */
function assertCronjobsAreRunning(Container $container): void
{
    $container->results->startCheck(Configuration::CHECK_CRONJOBS);
    if (!$container->config->isCheckEnabled(Configuration::CHECK_CRONJOBS)) {
        $container->results->markAsSkipped(Configuration::CHECK_CRONJOBS);
        return;
    }

    /** @var ResourceConnection $resourceConnection */
    $resourceConnection = $container->get(ResourceConnection::class);
    $connection = $resourceConnection->getConnection();

    $checkConfig = $container->config->getCheckConfiguration(Configuration::CHECK_CRONJOBS);
    $groupsToCheck = $checkConfig['groups'] ?? [];

    foreach ($groupsToCheck as ['group' => $group, 'maxOffset' => $maxOffset]) {
        $container->results->startCheck(Configuration::CHECK_CRONJOBS, "group::{$group}");
        assertCronjobsForGroupAreRunning($resourceConnection, $connection, $group, $maxOffset);
        $container->results->addResult(Configuration::CHECK_CRONJOBS, "group::{$group}");
    }
}

/**
 * @throws RuntimeException
 */
function assertCronjobsForGroupAreRunning(
    ResourceConnection $resourceConnection,
    AdapterInterface $connection,
    string $cronGroup,
    int $maxOffsetInMinutes,
): void {

    $select = getLastSuccessfulCronInGroupSelect($resourceConnection, $connection, $cronGroup, $maxOffsetInMinutes);

    $jobsFinishedInOffset = $connection->fetchAll($select);

    if (count($jobsFinishedInOffset) === 0) {
        throw new RuntimeException("No successful cron run found for '{$cronGroup}' in the last {$maxOffsetInMinutes} minutes");
    }
}

function getLastSuccessfulCronInGroupSelect(
    ResourceConnection $resourceConnection,
    AdapterInterface $connection,
    string $cronGroup,
    int $maxOffsetInMinutes,
): Select {
    /** @noinspection NullPointerExceptionInspection */
    return $connection->select()
        ->from(['c' => $resourceConnection->getTableName('cron_schedule')])
        ->where('c.status = ?', Schedule::STATUS_SUCCESS)
        ->where('c.group = ?', $cronGroup)
        ->where('c.scheduled_at IS NOT NULL') // ignore manually executed jobs
        ->where('c.finished_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)', $maxOffsetInMinutes)
        ->order('c.finished_at DESC')
        ->limit(1);
}
