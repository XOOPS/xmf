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

namespace Xmf\Object;

use Xmf\Enum\DataType;
use Xmf\Enum\RowStatus;

/**
 * Audit trail fields: row_flag (RowStatus), row_uid, row_dt.
 *
 * Provides initAuditVars() as a concrete helper that registers all 3 audit
 * fields in one call using the DataType enum, plus markDefunct()/isActive()
 * convenience methods.
 *
 * @tier     core
 * @requires PHP 8.4+
 */
trait AuditTrailTrait
{
    abstract protected function initAuditFields(): void;

    /**
     * Register all 3 audit trail fields at once.
     *
     * Usage in entity constructor:
     *   $this->initAuditVars();
     */
    protected function initAuditVars(): void
    {
        $this->initVar('row_flag', DataType::TxtBox->value, RowStatus::Active->value);
        $this->initVar('row_uid', DataType::Integer->value, 0);
        $this->initVar('row_dt', DataType::MediumTime->value, 0);
    }

    public function markDefunct(): void
    {
        $this->setVar('row_flag', RowStatus::Defunct->value);
    }

    public function isActive(): bool
    {
        return $this->getVar('row_flag') === RowStatus::Active->value;
    }
}
