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

namespace Xmf\Audit;

/**
 * Marker interface for Data Objects that support audit logging.
 *
 * Module handlers check $entity instanceof AuditableInterface before
 * calling AuditLogger::log(). Method names prefixed with getAudit*
 * to avoid collision with VersionAwareInterface.
 *
 * @tier     infrastructure
 */
interface AuditableInterface
{
    /**
     * Return the entity type string for audit logs.
     */
    public function getAuditEntityType(): string;

    /**
     * Return the entity's primary key value.
     */
    public function getAuditEntityId(): int;
}
