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

/**
 * Marker interface for pure services — deterministic, idempotent, no side effects.
 *
 * Implementing classes must not reference any infrastructure: no database, no cache,
 * no queue, no HTTP, no events. PHPArkitect enforces this at CI time.
 *
 * Pure services are safe to use inside DataMigration::up() without violating the
 * principle that migrations must not use domain objects.
 *
 * @tier extended
 */
interface PureServiceInterface
{
}
