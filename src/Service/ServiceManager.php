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

namespace Xmf\Service;

use Xmf\Enum\ServiceMode;

/** @tier extended  @source XOOPS 2.6.0  @requires PHP 8.1+ */
class ServiceManager
{
    /** @var array<string, list<array{provider: object, priority: int}>> */
    private array $providers = [];
    /** @var array<string, ServiceMode> */
    private array $modes = [];

    public function registerProvider(string $service, object $provider, int $priority = 0): void
    {
        $this->providers[$service][] = ['provider' => $provider, 'priority' => $priority];
        usort(
            $this->providers[$service],
            static fn(array $a, array $b): int => $b['priority'] <=> $a['priority'],
        );
    }

    public function getProvider(string $service): object
    {
        if (!isset($this->providers[$service]) || $this->providers[$service] === []) {
            return new NullServiceProvider();
        }

        return $this->providers[$service][0]['provider'];
    }

    public function setMode(string $service, ServiceMode $mode): void
    {
        $this->modes[$service] = $mode;
    }
}
