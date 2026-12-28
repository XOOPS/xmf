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

use Xmf\Enum\DataType;
use Xmf\Enum\ObjectStatus;
use Xmf\Enum\RowStatus;

/**
 * A named set of columns an entity can adopt wholesale.
 *
 * These column sets used to arrive as Xmf\Object traits. That never worked for a
 * generated entity of either style: SeoFieldsTrait, AuditTrailTrait and
 * CommonFieldsTrait each declare an abstract initVar-style hook that the
 * generator does not implement, so composing one produced a class that fatalled
 * at load — "contains 1 abstract method and must therefore be declared abstract".
 * An attribute entity cannot use them at all, having no initVar() to call.
 *
 * A preset expands into ordinary field declarations instead, so the columns reach
 * the entity, the DDL and the admin page by the same path as any other field.
 * The declarations mirror the traits' initVar() calls exactly, so an entity that
 * adopts a preset gets the columns the trait would have created.
 *
 * @tier 1 (core — pure data, no I/O)
 */
enum FieldPreset: string
{
    /** uid, title, status, date_created, date_updated, weight — mirrors CommonFieldsTrait. */
    case CommonFields = 'common_fields';

    /** meta_title, meta_description, meta_keywords, short_url — mirrors SeoFieldsTrait. */
    case Seo = 'seo';

    /** row_flag, row_uid, row_dt — mirrors AuditTrailTrait. */
    case AuditTrail = 'audit_trail';

    /** version_id, version_parent_id, version_label — the columns VersionAwareInterface entities carry. */
    case Versioning = 'versioning';

    /**
     * The field declarations this preset contributes.
     *
     * Never includes a primary key: presets are appended after the declared
     * fields, and position 0 is the key.
     *
     * @return list<array<string, mixed>>
     */
    public function fields(): array
    {
        return match ($this) {
            self::CommonFields => [
                ['name' => 'uid', 'type' => DataType::Integer, 'default' => 0],
                ['name' => 'title', 'type' => DataType::TxtBox, 'default' => '', 'maxlength' => 255, 'required' => true],
                ['name' => 'status', 'type' => DataType::Integer, 'default' => ObjectStatus::Draft->value],
                ['name' => 'date_created', 'type' => DataType::MediumTime, 'default' => 0],
                ['name' => 'date_updated', 'type' => DataType::MediumTime, 'default' => 0],
                ['name' => 'weight', 'type' => DataType::Integer, 'default' => 0],
            ],
            self::Seo => [
                ['name' => 'meta_title', 'type' => DataType::TxtBox, 'default' => ''],
                ['name' => 'meta_description', 'type' => DataType::TxtArea, 'default' => ''],
                ['name' => 'meta_keywords', 'type' => DataType::TxtBox, 'default' => ''],
                ['name' => 'short_url', 'type' => DataType::TxtBox, 'default' => ''],
            ],
            self::AuditTrail => [
                ['name' => 'row_flag', 'type' => DataType::TxtBox, 'default' => RowStatus::Active->value],
                ['name' => 'row_uid', 'type' => DataType::Integer, 'default' => 0],
                ['name' => 'row_dt', 'type' => DataType::MediumTime, 'default' => 0],
            ],
            self::Versioning => [
                ['name' => 'version_id', 'type' => DataType::Integer, 'default' => 0],
                ['name' => 'version_parent_id', 'type' => DataType::Integer, 'default' => 0],
                ['name' => 'version_label', 'type' => DataType::TxtBox, 'default' => ''],
            ],
        };
    }

    /**
     * The trait this preset replaces, or null where no trait ever existed.
     *
     * Used to point the developer at the preset when they compose the trait.
     */
    public function replacesTrait(): ?string
    {
        return match ($this) {
            self::CommonFields => 'Xmf\\Object\\CommonFieldsTrait',
            self::Seo => 'Xmf\\Object\\SeoFieldsTrait',
            self::AuditTrail => 'Xmf\\Object\\AuditTrailTrait',
            self::Versioning => null,
        };
    }

    /**
     * The preset that supplies the columns a given trait would have, if any.
     */
    public static function forTrait(string $fqcn): ?self
    {
        foreach (self::cases() as $preset) {
            if ($preset->replacesTrait() === $fqcn) {
                return $preset;
            }
        }

        return null;
    }
}
