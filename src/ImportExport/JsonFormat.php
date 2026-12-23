<?php

declare(strict_types=1);

namespace Xmf\ImportExport;

final readonly class JsonFormat implements FormatInterface
{
    public function read(string $input): \Generator
    {
        if ('' === trim($input)) {
            return;
        }

        $decoded = json_decode($input, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded) || !array_is_list($decoded) || !str_starts_with(ltrim($input), '[')) {
            throw new \InvalidArgumentException('JSON input must be an array of objects.');
        }
        // As arrays, {} and [] look the same.
        $objects = (array) json_decode($input, false, 512, JSON_THROW_ON_ERROR);
        foreach ($decoded as $index => $row) {
            if (!is_array($row) || !($objects[$index] ?? null) instanceof \stdClass) {
                throw new \InvalidArgumentException('Every JSON row must be an object.');
            }
            yield $row;
        }
    }

    public function write(iterable $rows): string
    {
        $data = [];
        foreach ($rows as $row) {
            $data[] = (object) $row; // read() accepts objects only
        }

        return json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function name(): string
    {
        return 'json';
    }
}
