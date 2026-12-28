<?php

declare(strict_types=1);

namespace Xmf\Test\Enum;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\DataType;

final class DataTypeTest extends TestCase
{
    public function testPhpTypeString(): void
    {
        $this->assertSame('string', DataType::TxtBox->phpType());
        $this->assertSame('string', DataType::TxtArea->phpType());
        $this->assertSame('string', DataType::Url->phpType());
        $this->assertSame('string', DataType::Email->phpType());
    }

    public function testPhpTypeInt(): void
    {
        $this->assertSame('int', DataType::Integer->phpType());
    }

    public function testPhpTypeFloat(): void
    {
        $this->assertSame('float', DataType::Float->phpType());
        $this->assertSame('float', DataType::Decimal->phpType());
        $this->assertSame('float', DataType::Money->phpType());
        $this->assertSame('float', DataType::Currency->phpType());
    }

    public function testPhpTypeArray(): void
    {
        $this->assertSame('array', DataType::ArrayType->phpType());
        $this->assertSame('array', DataType::SimpleArray->phpType());
        $this->assertSame('array', DataType::Json->phpType());
    }

    public function testPhpTypeVoid(): void
    {
        $this->assertSame('void', DataType::FormSection->phpType());
        $this->assertSame('void', DataType::FormSectionClose->phpType());
    }

    public function testTemporalTypesReturnInt(): void
    {
        $this->assertSame('int', DataType::ShortTime->phpType());
        $this->assertSame('int', DataType::DateTime->phpType());
    }

    public function testIsStorable(): void
    {
        $this->assertTrue(DataType::TxtBox->isStorable());
        $this->assertTrue(DataType::Integer->isStorable());
        $this->assertFalse(DataType::FormSection->isStorable());
        $this->assertFalse(DataType::FormSectionClose->isStorable());
    }

    public function testIsFileBased(): void
    {
        $this->assertTrue(DataType::File->isFileBased());
        $this->assertTrue(DataType::Image->isFileBased());
        $this->assertTrue(DataType::UrlLink->isFileBased());
        $this->assertFalse(DataType::TxtBox->isFileBased());
    }

    public function testIsTemporal(): void
    {
        $this->assertTrue(DataType::ShortTime->isTemporal());
        $this->assertTrue(DataType::MediumTime->isTemporal());
        $this->assertTrue(DataType::LongTime->isTemporal());
        $this->assertTrue(DataType::DateTime->isTemporal());
        $this->assertTrue(DataType::TimeOnly->isTemporal());
        $this->assertFalse(DataType::Integer->isTemporal());
    }

    public function testFromLegacy(): void
    {
        $this->assertSame(DataType::TxtBox, DataType::fromLegacy(1));
        $this->assertSame(DataType::Integer, DataType::fromLegacy(3));
    }

    public function testTryFromLegacyReturnsNull(): void
    {
        $this->assertNull(DataType::tryFromLegacy(999));
    }
}
