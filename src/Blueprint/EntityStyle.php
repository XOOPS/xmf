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

namespace Xmf\Blueprint;

/**
 * Persistence style for a generated entity.
 *
 * The two styles are not interchangeable: each selects a matching persistence
 * class and admin controller, because the entity shape decides which one can
 * load it.
 *
 * Xoops     — a \XoopsObject subclass built from initVar() calls, paired with a
 *             \XoopsPersistableObjectHandler. The historical Blueprint output.
 *
 * Attribute — a plain PHP class carrying #[Table] and #[Column] attributes and
 *             the EntityBridge trait, paired with an Xmf\Repository\EntityRepository.
 *             EntityMetadata reflects over those attributes, so this is the only
 *             style the Xmf\Repository stack can persist.
 *
 * @tier 1 (core — pure enum, zero deps)
 */
enum EntityStyle: string
{
    case Xoops = 'xoops';

    case Attribute = 'attribute';
}
