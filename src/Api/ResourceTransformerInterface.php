<?php

declare(strict_types=1);

namespace Xmf\Api;

interface ResourceTransformerInterface
{
    /** @return array<string, mixed> */
    public function transform(mixed $value, ResourceContext $context): array;
}
