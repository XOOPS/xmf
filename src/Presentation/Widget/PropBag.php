<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
*/

namespace Xmf\Presentation\Widget;

/** @tier extended */
final class PropBag
{
    /**
     * @param array<string, mixed> $props
     */
    public function __construct(private array $props)
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->props[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->props[$key] = $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->props);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->props;
    }
}
