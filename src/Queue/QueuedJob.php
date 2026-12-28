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

namespace Xmf\Queue;

/**
 * Attribute for configuring job processing behavior.
 *
 * Applied to classes implementing JobInterface. The QueueRunner reads
 * this attribute at processing time (not at boot/scan time) to determine
 * retry policy, timeout, and queue routing.
 *
 * Usage:
 *   #[QueuedJob(queue: 'email', retries: 3, backoff: 60, timeout: 120)]
 *   class SendWelcomeEmail implements JobInterface { ... }
 *
 * All parameters are optional. Defaults:
 *   queue: 'default', retries: 1, backoff: 0, timeout: 60
 *
 * @tier 3 (infrastructure)
 * @source Laravel job configuration concept, implemented as PHP 8 attribute
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class QueuedJob
{
    public function __construct(
        /** Queue name for routing (e.g., 'default', 'email', 'bulk') */
        public readonly string $queue = 'default',
        /** Maximum number of retry attempts on failure */
        public readonly int $retries = 1,
        /** Seconds to wait between retries (0 = immediate retry) */
        public readonly int $backoff = 0,
        /** Maximum seconds the job may run before being killed */
        public readonly int $timeout = 60,
    ) {
    }
}
