<?php

declare(strict_types=1);

namespace Xmf\Api;

interface ProblemMapperInterface
{
    public function map(\Throwable $error, RequestContext $context): ProblemDetails;
}
