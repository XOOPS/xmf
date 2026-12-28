<?php

declare(strict_types=1);

namespace Xmf\Test\Config;

use PHPUnit\Framework\TestCase;
use Xmf\Config\ConfigSchema;

final class ConfigSchemaTest extends TestCase
{
    public function testReadonlySchemaCarriesDefinitionValues(): void
    {
        $schema = new ConfigSchema(
            key: 'cache.driver',
            type: 'string',
            default: 'file',
            required: true,
            allowedValues: ['file', 'memory'],
        );

        $this->assertSame('cache.driver', $schema->key);
        $this->assertSame('string', $schema->type);
        $this->assertSame('file', $schema->default);
        $this->assertTrue($schema->required);
        $this->assertSame(['file', 'memory'], $schema->allowedValues);
    }
}
