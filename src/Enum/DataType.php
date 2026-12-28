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

namespace Xmf\Enum;

/**
 * DataType — backed enum replacing XOBJ_DTYPE_* and Dtype::TYPE_* constants.
 *
 * @tier     core
 * @source   XOOPS 2.6.0 Dtype + SmartObject XOBJ_DTYPE extensions
 * @requires PHP 8.1+
 */
enum DataType: int
{
    // Core XOOPS types (from Dtype.php constants)
    case TxtBox     = 1;
    case TxtArea    = 2;
    case Integer    = 3;
    case Url        = 4;
    case Email      = 5;
    case ArrayType  = 6;
    case Other      = 7;
    case Source      = 8;
    case ShortTime  = 9;
    case MediumTime = 10;
    case LongTime   = 11;
    // gap at 12 (legacy XOBJ_DTYPE_LIST — removed)
    case Float      = 13;
    case Decimal    = 14;
    case Enum       = 15;
    case Json       = 30;
    case DateTime   = 31;
    case TimeZone   = 32;
    case Money      = 33;
    case Date       = 35;   // Calendar date (YYYY-MM-DD string), no time component
    case Boolean    = 36;   // Boolean flag stored as tinyint 0/1

    // XMF extensions (SmartObject custom types)
    case SimpleArray     = 101;
    case Currency        = 200;
    case TimeOnly        = 202;
    case UrlLink         = 203;
    case File            = 204;
    case Image           = 205;
    case FormSection     = 210;
    case FormSectionClose = 211;

    public function phpType(): string
    {
        return match ($this) {
            self::Integer, self::Boolean => 'int',
            self::Float, self::Decimal, self::Money, self::Currency => 'float',
            self::ArrayType, self::SimpleArray, self::Json => 'array',
            self::ShortTime, self::MediumTime, self::LongTime, self::DateTime, self::TimeOnly => 'int',
            self::FormSection, self::FormSectionClose => 'void',
            default => 'string',  // TxtBox, TxtArea, Email, Url, Enum, Date, TimeZone, File, Image, etc.
        };
    }

    public function isStorable(): bool
    {
        return !in_array($this, [self::FormSection, self::FormSectionClose], true);
    }

    public function isFileBased(): bool
    {
        return in_array($this, [self::File, self::Image, self::UrlLink], true);
    }

    public function isTemporal(): bool
    {
        return in_array($this, [self::ShortTime, self::MediumTime, self::LongTime, self::DateTime, self::TimeOnly], true);
    }
    public static function fromLegacy(int $value): self
    {
        return self::from($value);
    }
    public static function tryFromLegacy(int $value): ?self
    {
        return self::tryFrom($value);
    }
}
