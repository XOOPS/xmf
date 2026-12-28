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

namespace Xmf\Seo\StructuredData\Testing;

use PHPUnit\Framework\TestCase;
use Xmf\Seo\StructuredData\StructuredDataProviderInterface;

/**
 * Behavioral conformance suite for StructuredDataProviderInterface (RFC-002 §5).
 * A module's provider test extends this and returns its provider + a known key.
 *
 * @tier testing  @requires PHP 8.2+
 */
abstract class StructuredDataProviderContractTestCase extends TestCase
{
    abstract protected function createProvider(): StructuredDataProviderInterface;

    /** An entity key the provider supports(). */
    abstract protected function knownKey(): string;

    public function testSchemaTypeIsBareSchemaOrgType(): void
    {
        self::assertMatchesRegularExpression(
            '/^[A-Z][A-Za-z0-9]*$/',
            $this->createProvider()->schemaType(),
        );
    }

    public function testSupportsKnownKey(): void
    {
        self::assertTrue($this->createProvider()->supports($this->knownKey()));
    }

    public function testIdIsStableAcrossCalls(): void
    {
        $p = $this->createProvider();
        self::assertSame($p->schemaId($this->knownKey()), $p->schemaId($this->knownKey()));
    }

    public function testIdMatchesUlidUriScheme(): void
    {
        self::assertMatchesRegularExpression(
            '#/id/[A-Za-z][A-Za-z0-9]*/[0-7][0-9A-HJKMNP-TV-Z]{25}$#',
            $this->createProvider()->schemaId($this->knownKey()),
        );
    }

    public function testBodyHasNoContext(): void
    {
        self::assertArrayNotHasKey('@context', $this->createProvider()->toStructuredData($this->knownKey()));
    }

    public function testBodyHasNoIdOrTypeKeys(): void
    {
        // The compiler adds @id/@type; the body must not carry them.
        $body = $this->createProvider()->toStructuredData($this->knownKey());
        self::assertArrayNotHasKey('@id', $body);
        self::assertArrayNotHasKey('@type', $body);
    }

    public function testUnsupportedKeyThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->createProvider()->toStructuredData('definitely-unknown-key-000');
    }
}
