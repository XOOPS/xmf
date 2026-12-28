<?php

declare(strict_types=1);

namespace Xmf\Api;

interface StateProviderInterface
{
    public function provide(Operation $operation, RequestContext $context): mixed;
}
