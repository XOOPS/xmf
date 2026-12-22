<?php

declare(strict_types=1);

namespace Xmf\ImportExport;

final class FieldMap
{
    /** @var array<string, array{target: string, transform: \Closure|null}> */
    private array $mappings = [];

    /** @var array<string, mixed> */
    private array $defaults = [];

    /** @param callable(mixed): mixed|null $transform */
    public function addMapping(string $source, string $target, ?callable $transform = null): self
    {
        if ('' === trim($source) || '' === trim($target)) {
            throw new \InvalidArgumentException('Source and target field names cannot be empty.');
        }
        $this->mappings[$source] = [
            'target' => $target,
            'transform' => null === $transform ? null : $transform(...),
        ];

        return $this;
    }

    public function addDefault(string $target, mixed $value): self
    {
        if ('' === trim($target)) {
            throw new \InvalidArgumentException('A default target field cannot be empty.');
        }
        $this->defaults[$target] = $value;

        return $this;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function apply(array $row): array
    {
        $mapped = [];
        $consumed = [];
        foreach ($this->mappings as $source => $mapping) {
            if (!array_key_exists($source, $row)) {
                continue;
            }
            $value = $row[$source];
            if (null !== $mapping['transform']) {
                $value = ($mapping['transform'])($value);
            }
            $mapped[$mapping['target']] = $value;
            $consumed[$source] = true;
        }
        foreach ($row as $name => $value) {
            if (!isset($consumed[$name])) {
                $mapped[$name] = $value;
            }
        }

        return $mapped + $this->defaults;
    }

    /** @return list<string> */
    public function getTargetFields(): array
    {
        return array_values(array_map(static fn(array $mapping): string => $mapping['target'], $this->mappings));
    }
}
