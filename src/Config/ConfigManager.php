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

namespace Xmf\Config;

/** @tier extended   @requires PHP 8.2+ */
final class ConfigManager
{
    private array $values = [];
    /** @var array<string, ConfigSchema> */
    private array $schemas = [];

    public function defineSchema(ConfigSchema ...$schemas): void
    {
        foreach ($schemas as $schema) {
            $this->schemas[$schema->key] = $schema;
        }
    }

    public function load(array $rawConfig, array $envOverrides = []): void
    {
        $merged = array_merge($rawConfig, $envOverrides);

        foreach ($this->schemas as $key => $schema) {
            if (isset($merged[$key])) {
                $value = $merged[$key];
                if ($schema->allowedValues !== null && !in_array($value, $schema->allowedValues, true)) {
                    throw new \InvalidArgumentException("Value for '{$key}' is not in allowed values");
                }
                $this->values[$key] = $value;
            } elseif ($schema->required && !isset($this->values[$key])) {
                throw new \RuntimeException("Required config key missing: {$key}");
            } else {
                $this->values[$key] = $schema->default;
            }
        }

        foreach ($merged as $key => $value) {
            if (!isset($this->schemas[$key])) {
                $this->values[$key] = $value;
            }
        }
    }

    public function get(string $key): mixed
    {
        if (array_key_exists($key, $this->values)) {
            return $this->values[$key];
        }

        if (str_contains($key, '.')) {
            $parts = explode('.', $key);
            $current = $this->values;
            foreach ($parts as $part) {
                if (!is_array($current) || !array_key_exists($part, $current)) {
                    return null;
                }
                $current = $current[$part];
            }
            return $current;
        }

        return null;
    }
}
