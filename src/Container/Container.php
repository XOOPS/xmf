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

namespace Xmf\Container;

use Psr\Container\ContainerInterface;

/**
 * Lightweight DI Container — lazy factories, singletons, self-aware injection.
 *
 * @tier     core
 * @requires PHP 8.1+
 */
final class Container implements ContainerInterface
{
    private static ?self $instance = null;
    /** @var array<string, object> */
    private array $entries = [];
    /** @var array<string, \Closure> */
    private array $factories = [];
    /** @var array<string, bool> */
    private array $shared = [];

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }
    public function factory(string $id, \Closure $factory, bool $shared = false): void
    {
        $this->factories[$id] = $factory;
        $this->shared[$id] = $shared;
    }

    public function singleton(string $id, \Closure $factory): void
    {
        $this->factory($id, $factory, true);
    }

    public function get(string $id): mixed
    {
        if (isset($this->entries[$id])) {
            return $this->entries[$id];
        }

        if (!isset($this->factories[$id])) {
            throw new NotFoundException("No entry found for: {$id}");
        }

        try {
            $result = ($this->factories[$id])($this);
        } catch (\Throwable $exception) {
            throw new ContainerException(
                "Failed to resolve container entry: {$id}",
                0,
                $exception,
            );
        }

        if ($this->shared[$id]) {
            $this->entries[$id] = $result;
            unset($this->factories[$id]);
        }

        return $result;
    }

    public function has(string $id): bool
    {
        return isset($this->entries[$id]) || isset($this->factories[$id]);
    }

    /**
     * Return all registered service names (both resolved and pending).
     *
     * @return list<string>
     */
    public function getRegisteredNames(): array
    {
        return array_values(array_unique([
            ...array_keys($this->entries),
            ...array_keys($this->factories),
        ]));
    }

    /**
     * Eagerly resolve all registered services to detect wiring errors.
     *
     * Intended for install-time or CI validation, not production page loads.
     * Returns an array of service names that failed, mapped to error messages.
     *
     * @return array<string, string> name => error message (empty = all OK)
     */
    public function validate(): array
    {
        $errors = [];
        foreach ($this->getRegisteredNames() as $name) {
            try {
                $this->get($name);
            } catch (\Throwable $e) {
                $errors[$name] = $e->getMessage();
            }
        }
        return $errors;
    }
}
