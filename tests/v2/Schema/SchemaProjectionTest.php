<?php

declare(strict_types=1);

namespace Xmf\Test\Schema;

use PHPUnit\Framework\TestCase;
use Xmf\Schema\AccessHint;
use Xmf\Schema\FieldDefinition;
use Xmf\Schema\FieldType;
use Xmf\Schema\IndexDefinition;
use Xmf\Schema\PresentationHint;
use Xmf\Schema\Projection\SchemaToMigrationProjection;
use Xmf\Schema\Projection\SchemaToOpenApiProjection;
use Xmf\Schema\Projection\SchemaToValidatorProjection;
use Xmf\Schema\SchemaDefinition;
use Xmf\Schema\SchemaVersion;

final class SchemaProjectionTest extends TestCase
{
    public function testIndependentProjectionsDoNotLeakDatabaseOrSensitiveFields(): void
    {
        $schema = new SchemaDefinition('article', new SchemaVersion(2), 'conduit_articles', [
            new FieldDefinition(
                'id',
                FieldType::Integer,
                access: new AccessHint(apiReadable: false, apiWritable: false),
            ),
            new FieldDefinition(
                'title',
                FieldType::String,
                required: true,
                maximumLength: 255,
                access: new AccessHint(apiReadable: true, apiWritable: true, formVisible: true),
                presentation: new PresentationHint('Title', 'text'),
            ),
            new FieldDefinition(
                'internalToken',
                FieldType::String,
                column: 'internal_token',
                access: new AccessHint(sensitive: true),
            ),
        ], indexes: [new IndexDefinition('idx_title', ['title'])]);

        $migration = (new SchemaToMigrationProjection())->project($schema);
        self::assertSame(['id', 'title', 'internal_token'], array_column($migration['columns'], 'name'));

        $output = (new SchemaToOpenApiProjection())->project($schema);
        self::assertSame(['title'], array_keys($output['properties']));
        self::assertArrayNotHasKey('internalToken', $output['properties']);

        $input = (new SchemaToOpenApiProjection())->project($schema, true);
        self::assertSame(['title'], array_keys($input['properties']));
        self::assertSame(['title'], array_keys((new SchemaToValidatorProjection())->project($schema)));
    }

    public function testContradictoryOrDanglingMetadataFailsCompilation(): void
    {
        $this->expectException(\LogicException::class);
        new SchemaDefinition(
            'bad',
            new SchemaVersion(1),
            'bad',
            [new FieldDefinition('id', FieldType::Integer)],
            indexes: [new IndexDefinition('missing', ['unknown'])],
        );
    }
}
