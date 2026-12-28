<?php

declare(strict_types=1);

namespace Xmf\Test\Blueprint;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xmf\Blueprint\BlueprintDefinition;
use Xmf\Blueprint\EntityGenerator;
use Xmf\Blueprint\EntityStyle;
use Xmf\Blueprint\FieldPreset;
use Xmf\Blueprint\TemplateEngine;
use Xmf\Convention\NamingConvention;
use Xmf\Repository\EntityMetadata;

final class FieldPresetTest extends TestCase
{
    private EntityGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new EntityGenerator(new TemplateEngine());
    }

    /**
     * A preset must contribute exactly the columns its trait's initVar() calls
     * created — that equivalence is the whole reason the preset can replace it.
     *
     * @param list<string> $expected
     */
    #[DataProvider('presetColumns')]
    public function testPresetContributesTheTraitsColumns(FieldPreset $preset, array $expected): void
    {
        $names = array_map(
            static fn (array $f): string => (string) $f['name'],
            $preset->fields(),
        );

        self::assertSame($expected, $names);
    }

    /**
     * @return array<string, array{FieldPreset, list<string>}>
     */
    public static function presetColumns(): array
    {
        return [
            'common' => [FieldPreset::CommonFields, [
                'uid', 'title', 'status', 'date_created', 'date_updated', 'weight',
            ]],
            'seo' => [FieldPreset::Seo, [
                'meta_title', 'meta_description', 'meta_keywords', 'short_url',
            ]],
            'audit' => [FieldPreset::AuditTrail, [
                'row_flag', 'row_uid', 'row_dt',
            ]],
            'versioning' => [FieldPreset::Versioning, [
                'version_id', 'version_parent_id', 'version_label',
            ]],
        ];
    }

    public function testNoPresetSuppliesAPrimaryKey(): void
    {
        foreach (FieldPreset::cases() as $preset) {
            foreach ($preset->fields() as $field) {
                self::assertArrayNotHasKey('primaryKey', $field, $preset->name);
            }
        }
    }

    public function testPresetsReachTheAttributeEntityAndTheDdl(): void
    {
        $def = new BlueprintDefinition('umami', entityStyle: EntityStyle::Attribute);
        $def->addEntity('recipe', [
            ['name' => 'recipe_id', 'type' => 'INT'],
            ['name' => 'summary', 'type' => 'TXTAREA'],
        ]);
        $def->addFieldPresets('recipe', [FieldPreset::Seo, FieldPreset::AuditTrail]);
        $def->setTableName('recipe', 'umami_recipes');

        $naming = new NamingConvention('umami');
        $code = $this->generator->generateEntity($def, 'recipe', $naming);
        $sql = $this->generator->generateSql($def, 'recipe', $naming);

        foreach (['meta_title', 'meta_description', 'meta_keywords', 'short_url', 'row_flag', 'row_uid', 'row_dt'] as $column) {
            self::assertStringContainsString("#[Column('{$column}')]", $code, $column);
            self::assertStringContainsString("`{$column}`", $sql, $column);
        }

        // Types survive the DataType-declared preset fields.
        self::assertStringContainsString('public string $metaTitle = \'\';', $code);
        self::assertStringContainsString('public int $rowUid = 0;', $code);
        self::assertStringContainsString("public string \$rowFlag = 'Active';", $code);
        self::assertStringContainsString('`row_dt` int(10)', $sql);
        self::assertStringContainsString('`meta_description` text', $sql);
    }

    public function testPresetsReachTheLegacyEntity(): void
    {
        $def = new BlueprintDefinition('legacy');
        $def->addEntity('post', [['name' => 'post_id', 'type' => 'INT']]);
        $def->addFieldPresets('post', [FieldPreset::Seo]);

        $code = $this->generator->generateEntity($def, 'post', new NamingConvention('legacy'));

        self::assertStringContainsString("initVar('meta_title', XOBJ_DTYPE_TXTBOX", $code);
        self::assertStringContainsString("initVar('meta_description', XOBJ_DTYPE_TXTAREA", $code);
    }

    /**
     * A column the entity declares itself must win, so adopting CommonFields does
     * not replace a bespoke title — and must not trip the duplicate-column guard.
     */
    public function testDeclaredFieldWinsOverThePresetVersion(): void
    {
        $def = new BlueprintDefinition('winner', entityStyle: EntityStyle::Attribute);
        $def->addEntity('thing', [
            ['name' => 'thing_id', 'type' => 'INT'],
            ['name' => 'title', 'type' => 'TXTAREA'],
        ]);
        $def->addFieldPresets('thing', [FieldPreset::CommonFields]);

        $naming = new NamingConvention('winner');
        $code = $this->generator->generateEntity($def, 'thing', $naming);

        self::assertSame(1, substr_count($code, "#[Column('title')]"));
        // The declared TXTAREA wins over the preset's 255-char TxtBox.
        self::assertStringContainsString('`title` text', $this->generator->generateSql($def, 'thing', $naming));
    }

    public function testPresetsAreNotAppliedToAnEntityWithNoDeclaredFields(): void
    {
        $def = new BlueprintDefinition('empty', entityStyle: EntityStyle::Attribute);
        $def->addEntity('thing', []);
        $def->addFieldPresets('thing', [FieldPreset::Seo]);

        self::assertSame([], $def->getFields('thing'), 'a preset must never supply the primary key');
    }

    /**
     * The generated class must still load and be readable by the metadata layer
     * once presets have contributed to it.
     */
    public function testEntityWithPresetsIsReadableByEntityMetadata(): void
    {
        $def = new BlueprintDefinition('presetmeta', entityStyle: EntityStyle::Attribute);
        $def->addEntity('article', [
            ['name' => 'article_id', 'type' => 'INT'],
            ['name' => 'body', 'type' => 'TXTAREA'],
        ]);
        $def->addFieldPresets('article', [FieldPreset::CommonFields, FieldPreset::Seo, FieldPreset::Versioning]);
        $def->setTableName('article', 'presetmeta_articles');

        $code = $this->generator->generateEntity($def, 'article', new NamingConvention('presetmeta'));

        $file = sys_get_temp_dir() . '/xmf_preset_' . uniqid('', false) . '.php';
        file_put_contents($file, $code);
        try {
            require $file;
        } finally {
            @unlink($file);
        }

        $meta = EntityMetadata::for('Presetmeta\Article');

        self::assertSame('presetmeta_articles', $meta->getTableName());
        self::assertSame('article_id', $meta->getPrimaryKeyColumn());
        self::assertSame(
            ['article_id', 'body', 'uid', 'title', 'status', 'date_created', 'date_updated',
                'weight', 'meta_title', 'meta_description', 'meta_keywords', 'short_url',
                'version_id', 'version_parent_id', 'version_label'],
            array_keys($meta->getColumns()),
        );

        $entity = $meta->hydrateEntity('Presetmeta\Article', [
            'article_id' => '3',
            'title' => 'Dairy-free eclairs',
            'meta_title' => 'Eclairs',
            'row_flag' => 'ignored — not adopted',
        ]);

        self::assertSame(3, $entity->id);
        self::assertSame('Eclairs', $entity->getVar('meta_title'));
        self::assertFalse($meta->hasColumn('row_flag'), 'AuditTrail was not adopted');
    }
}
