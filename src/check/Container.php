<?php

declare(strict_types=1);

namespace IntegerNet\Healthcheck;

use Exception;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\ObjectManagerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

class Container
{
    public function __construct(
        public readonly Configuration $config,
        public readonly ObjectManagerInterface $objectManager,
        public readonly DeploymentConfig $deploymentConfig,
        public readonly LoggerInterface $logger,
        public readonly ?Results $results = null,
    ) {}

    /**
     * @template T
     *
     * @param class-string<T> $type
     *
     * @return T
     */
    public function get(string $type): object
    {
        return $this->objectManager->get($type);
    }

    /**
     * @template T
     *
     * @param class-string<T> $type
     *
     * @return T
     */
    public function create(string $type, array $arguments = []): object
    {
        return $this->objectManager->create($type, $arguments);
    }

    public function getEnvConfig(string $section): mixed
    {
        try {
            return $this->deploymentConfig->get($section);
        } catch (Exception $e) {
            throw new RuntimeException("Could not get get DeploymentConfig '{$section}'", previous: $e);
        }
    }
}
