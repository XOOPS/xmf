<?php

declare(strict_types=1);

namespace Xmf\Api;

interface StateProcessorInterface
{
    public function process(mixed $input, Operation $operation, RequestContext $context): mixed;
}
