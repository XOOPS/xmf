<?php

declare(strict_types=1);

namespace Xmf\Api;

use Psr\Container\ContainerInterface;

final readonly class OperationExecutor
{
    public function __construct(private ContainerInterface $services)
    {
    }

    public function execute(Operation $operation, RequestContext $context, mixed $input = null): mixed
    {
        if ($operation->processor !== null) {
            $processor = $this->services->get($operation->processor);
            if (!$processor instanceof StateProcessorInterface) {
                throw new \LogicException("Service '{$operation->processor}' is not an API state processor.");
            }

            return $processor->process($input, $operation, $context);
        }

        $providerId = $operation->provider
            ?? throw new \LogicException("Operation '{$operation->name}' has no provider or processor.");
        $provider = $this->services->get($providerId);
        if (!$provider instanceof StateProviderInterface) {
            throw new \LogicException("Service '{$providerId}' is not an API state provider.");
        }

        return $provider->provide($operation, $context);
    }
}
