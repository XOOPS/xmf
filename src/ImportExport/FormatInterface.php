<?php

declare(strict_types=1);

namespace Xmf\ImportExport;

interface FormatInterface
{
    /** @return iterable<int, array<string, mixed>> */
    public function read(string $input): iterable;

    /** @param iterable<int, array<string, mixed>> $rows */
    public function write(iterable $rows): string;

    public function name(): string;
}
