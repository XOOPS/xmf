<?php

declare(strict_types=1);

namespace Xmf\Test\Blueprint;

use Xmf\Repository\EntityBridge;

/**
 * A third-party trait that composes EntityBridge rather than rivalling it.
 *
 * Its methods ARE the bridge's methods, so PHP resolves them to one definition.
 * Rejecting it as a collision was a false positive.
 */
trait BridgeWrapperTrait
{
    use EntityBridge;
}
