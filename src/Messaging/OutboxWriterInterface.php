<?php

declare(strict_types=1);

namespace Xmf\Messaging;

interface OutboxWriterInterface
{
    public function append(OutboxMessage $message): void;
}
