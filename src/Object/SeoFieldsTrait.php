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

/**
 * SEO meta fields: meta_title, meta_description, meta_keywords, short_url.
 *
 * Provides initSeoVars() as a concrete helper that registers all 4 SEO
 * fields in one call using the DataType enum.
 *
 * @tier     core
 * @source   SmartObject (SmartMetagen)
 * @requires PHP 8.4+
 */
trait SeoFieldsTrait
{
    abstract protected function initSeoFields(): void;

    /**
     * Register all 4 SEO fields at once.
     *
     * Usage in entity constructor:
     *   $this->initSeoVars();
     */
    protected function initSeoVars(): void
    {
        $this->initVar('meta_title', DataType::TxtBox->value, '');
        $this->initVar('meta_description', DataType::TxtArea->value, '');
        $this->initVar('meta_keywords', DataType::TxtBox->value, '');
        $this->initVar('short_url', DataType::TxtBox->value, '');
    }
}
