<?php

declare(strict_types=1);

namespace Xmf\Schema;

final readonly class PresentationHint
{
    /** @param array<string, scalar|null> $options */
    public function __construct(
        public string $label = '',
        public string $control = '',
        public array $options = [],
    ) {
    }
}
