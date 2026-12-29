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

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Stock\CtaWidget;
use Xmf\Presentation\Widget\PropDefinition;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Test\Fixtures\TestPropWidget;

#[CoversClass(PropSchema::class)]
final class PropSchemaTest extends TestCase
{
    // -----------------------------------------------------------------------
    // resolve()
    // -----------------------------------------------------------------------

    #[Test]
    public function resolveEmptySchemaReturnsEmptyArray(): void
    {
        $schema = new PropSchema();

        self::assertSame([], $schema->resolve([]));
        // Unknown keys are now passed through (needed for data-carrying props like TableWidget columns/rows)
        self::assertSame(['unknown' => 'ignored'], $schema->resolve(['unknown' => 'ignored']));
    }

    #[Test]
    public function resolveAppliesDefaultsWhenNoOverrides(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int', default: 10),
            'title' => new PropDefinition(name: 'title', type: 'string', default: 'hello'),
        ]);

        $result = $schema->resolve([]);

        self::assertSame(10, $result['limit']);
        self::assertSame('hello', $result['title']);
    }

    #[Test]
    public function resolveAppliesOverridesOverDefaults(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int', default: 10),
            'title' => new PropDefinition(name: 'title', type: 'string', default: 'hello'),
        ]);

        $result = $schema->resolve(['limit' => 25, 'title' => 'world']);

        self::assertSame(25, $result['limit']);
        self::assertSame('world', $result['title']);
    }

    #[Test]
    public function resolvePassesThroughUnknownOverrideKeys(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int', default: 10),
        ]);

        $result = $schema->resolve(['limit' => 5, 'nonexistent' => 'ignored']);

        // Unknown keys are preserved (passthrough) for data-carrying props
        self::assertSame(5, $result['limit']);
        self::assertSame('ignored', $result['nonexistent']);
    }

    #[Test]
    public function resolveCastsStringToIntForIntType(): void
    {
        $schema = new PropSchema([
            'count' => new PropDefinition(name: 'count', type: 'int', default: 1),
        ]);

        $result = $schema->resolve(['count' => '5']);

        self::assertSame(5, $result['count']);
        self::assertIsInt($result['count']);
    }

    #[Test]
    public function resolveCastsValuesToBool(): void
    {
        $schema = new PropSchema([
            'active' => new PropDefinition(name: 'active', type: 'bool', default: false),
        ]);

        $result = $schema->resolve(['active' => 1]);

        self::assertSame(true, $result['active']);
        self::assertIsBool($result['active']);
    }

    #[Test]
    public function resolveCastsValuesToString(): void
    {
        $schema = new PropSchema([
            'label' => new PropDefinition(name: 'label', type: 'string', default: ''),
        ]);

        $result = $schema->resolve(['label' => 42]);

        self::assertSame('42', $result['label']);
        self::assertIsString($result['label']);
    }

    #[Test]
    public function resolveReturnsNullWhenDefaultIsNull(): void
    {
        $schema = new PropSchema([
            'optional' => new PropDefinition(name: 'optional', type: 'string', default: null),
        ]);

        $result = $schema->resolve([]);

        self::assertNull($result['optional']);
    }

    // -----------------------------------------------------------------------
    // validate()
    // -----------------------------------------------------------------------

    #[Test]
    public function validateReturnsEmptyArrayForValidProps(): void
    {
        $schema = new PropSchema([
            'limit'  => new PropDefinition(name: 'limit', type: 'int', default: 10, min: 1, max: 100),
            'title'  => new PropDefinition(name: 'title', type: 'string', default: 'ok', maxLength: 50),
            'layout' => new PropDefinition(name: 'layout', type: 'select', default: 'list', options: ['list', 'grid']),
        ]);

        $errors = $schema->validate(['limit' => 10, 'title' => 'ok', 'layout' => 'list']);

        self::assertSame([], $errors);
    }

    #[Test]
    public function validateReturnsErrorWhenIntBelowMin(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int', default: 5, min: 1),
        ]);

        $errors = $schema->validate(['limit' => 0]);

        self::assertCount(1, $errors);
        self::assertStringContainsString("'limit' must be >= 1", $errors[0]);
    }

    #[Test]
    public function validateReturnsErrorWhenIntAboveMax(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int', default: 5, max: 50),
        ]);

        $errors = $schema->validate(['limit' => 99]);

        self::assertCount(1, $errors);
        self::assertStringContainsString("'limit' must be <= 50", $errors[0]);
    }

    #[Test]
    public function validateReturnsErrorWhenStringExceedsMaxLength(): void
    {
        $schema = new PropSchema([
            'title' => new PropDefinition(name: 'title', type: 'string', default: '', maxLength: 5),
        ]);

        $errors = $schema->validate(['title' => 'toolongstring']);

        self::assertCount(1, $errors);
        self::assertStringContainsString("'title' must be at most 5 characters", $errors[0]);
    }

    #[Test]
    public function validateReturnsErrorWhenStringBelowMinLength(): void
    {
        $schema = new PropSchema([
            'title' => new PropDefinition(name: 'title', type: 'string', default: '', minLength: 3),
        ]);

        $errors = $schema->validate(['title' => 'hi']);

        self::assertCount(1, $errors);
        self::assertStringContainsString("'title' must be at least 3 characters", $errors[0]);
    }

    #[Test]
    public function validateReturnsErrorWhenSelectValueNotInOptions(): void
    {
        $schema = new PropSchema([
            'layout' => new PropDefinition(name: 'layout', type: 'select', default: 'list', options: ['list', 'grid']),
        ]);

        $errors = $schema->validate(['layout' => 'carousel']);

        self::assertCount(1, $errors);
        self::assertStringContainsString("'layout' must be one of", $errors[0]);
        self::assertStringContainsString('list', $errors[0]);
        self::assertStringContainsString('grid', $errors[0]);
    }

    #[Test]
    public function validateAccumulatesMultipleErrors(): void
    {
        $schema = new PropSchema([
            'limit'  => new PropDefinition(name: 'limit', type: 'int', default: 5, min: 1, max: 10),
            'title'  => new PropDefinition(name: 'title', type: 'string', default: '', maxLength: 5),
            'layout' => new PropDefinition(name: 'layout', type: 'select', default: 'list', options: ['list', 'grid']),
        ]);

        $errors = $schema->validate(['limit' => 0, 'title' => 'toolongstring', 'layout' => 'invalid']);

        self::assertCount(3, $errors);
    }

    #[Test]
    public function validateUsesDefaultWhenPropKeyAbsent(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int', default: 10, min: 1, max: 50),
        ]);

        // No 'limit' key supplied — should use default (10) which is valid
        $errors = $schema->validate([]);

        self::assertSame([], $errors);
    }

    // -----------------------------------------------------------------------
    // fromClass()
    // -----------------------------------------------------------------------

    #[Test]
    public function fromClassBuildsCorrectNumberOfProps(): void
    {
        $schema = PropSchema::fromClass(TestPropWidget::class);

        // 3 props with #[Prop], 1 without — must be 3
        self::assertCount(3, $schema->definitions());
        self::assertFalse($schema->has('internal'));
    }

    #[Test]
    public function fromClassReadsIntPropCorrectly(): void
    {
        $schema = PropSchema::fromClass(TestPropWidget::class);

        self::assertTrue($schema->has('limit'));
        $def = $schema->definitions()['limit'];
        self::assertSame('int', $def->type);
        self::assertSame(5, $def->default);
        self::assertSame(1, $def->min);
        self::assertSame(50, $def->max);
        self::assertSame('Limit', $def->label);
    }

    #[Test]
    public function fromClassReadsStringPropCorrectly(): void
    {
        $schema = PropSchema::fromClass(TestPropWidget::class);

        self::assertTrue($schema->has('title'));
        $def = $schema->definitions()['title'];
        self::assertSame('string', $def->type);
        self::assertSame('hello', $def->default);
        self::assertSame(100, $def->maxLength);
        self::assertSame('Title', $def->label);
    }

    #[Test]
    public function fromClassReadsSelectPropCorrectly(): void
    {
        $schema = PropSchema::fromClass(TestPropWidget::class);

        self::assertTrue($schema->has('layout'));
        $def = $schema->definitions()['layout'];
        self::assertSame('select', $def->type);
        self::assertSame('list', $def->default);
        self::assertSame(['list', 'grid', 'carousel'], $def->options);
        self::assertSame('Layout', $def->label);
    }

    #[Test]
    public function fromClassIgnoresPropertiesWithoutPropAttribute(): void
    {
        $schema = PropSchema::fromClass(TestPropWidget::class);

        self::assertArrayNotHasKey('internal', $schema->definitions());
    }

    // -----------------------------------------------------------------------
    // fromManifest()
    // -----------------------------------------------------------------------

    #[Test]
    public function fromManifestBuildsSchemaFromArray(): void
    {
        $manifest = [
            'limit' => [
                'type'    => 'int',
                'default' => 10,
                'label'   => 'Item Limit',
                'min'     => 1,
                'max'     => 100,
            ],
            'title' => [
                'type'      => 'string',
                'default'   => 'Welcome',
                'label'     => 'Title',
                'maxLength' => 200,
            ],
        ];

        $schema = PropSchema::fromManifest($manifest);

        self::assertCount(2, $schema->definitions());
        self::assertTrue($schema->has('limit'));
        self::assertTrue($schema->has('title'));
    }

    #[Test]
    public function fromManifestParsesIntConstraintsCorrectly(): void
    {
        $schema = PropSchema::fromManifest([
            'count' => ['type' => 'int', 'default' => 5, 'label' => 'Count', 'min' => 1, 'max' => 50],
        ]);

        $def = $schema->definitions()['count'];
        self::assertSame('int', $def->type);
        self::assertSame(5, $def->default);
        self::assertSame(1, $def->min);
        self::assertSame(50, $def->max);
    }

    #[Test]
    public function fromManifestParsesStringConstraintsCorrectly(): void
    {
        $schema = PropSchema::fromManifest([
            'slug' => [
                'type'        => 'string',
                'default'     => 'default',
                'label'       => 'Slug',
                'minLength'   => 3,
                'maxLength'   => 100,
                'description' => 'A URL-safe slug.',
            ],
        ]);

        $def = $schema->definitions()['slug'];
        self::assertSame('string', $def->type);
        self::assertSame(3, $def->minLength);
        self::assertSame(100, $def->maxLength);
        self::assertSame('A URL-safe slug.', $def->description);
    }

    #[Test]
    public function fromManifestParsesSelectOptionsCorrectly(): void
    {
        $schema = PropSchema::fromManifest([
            'layout' => [
                'type'    => 'select',
                'default' => 'list',
                'label'   => 'Layout',
                'options' => ['list', 'grid', 'carousel'],
            ],
        ]);

        $def = $schema->definitions()['layout'];
        self::assertSame('select', $def->type);
        self::assertSame(['list', 'grid', 'carousel'], $def->options);
    }

    #[Test]
    public function fromManifestUsesDefaultsForMissingKeys(): void
    {
        $schema = PropSchema::fromManifest([
            'bare' => [],
        ]);

        $def = $schema->definitions()['bare'];
        self::assertSame('string', $def->type);
        self::assertNull($def->default);
        self::assertSame('', $def->label);
        self::assertSame('', $def->description);
        self::assertNull($def->min);
        self::assertNull($def->max);
        self::assertNull($def->minLength);
        self::assertNull($def->maxLength);
        self::assertSame([], $def->options);
    }

    // -----------------------------------------------------------------------
    // toArray()
    // -----------------------------------------------------------------------

    #[Test]
    public function toArraySerializesBackToInputFormat(): void
    {
        $input = [
            'limit' => [
                'type'    => 'int',
                'default' => 10,
                'label'   => 'Limit',
                'min'     => 1,
                'max'     => 100,
            ],
        ];

        $schema = PropSchema::fromManifest($input);
        $output = $schema->toArray();

        self::assertArrayHasKey('limit', $output);
        self::assertSame('int', $output['limit']['type']);
        self::assertSame(10, $output['limit']['default']);
        self::assertSame('Limit', $output['limit']['label']);
        self::assertSame(1, $output['limit']['min']);
        self::assertSame(100, $output['limit']['max']);
    }

    #[Test]
    public function toArrayOmitsNullConstraints(): void
    {
        $schema = PropSchema::fromManifest([
            'title' => ['type' => 'string', 'default' => 'hello', 'label' => 'Title'],
        ]);

        $output = $schema->toArray();

        self::assertArrayNotHasKey('min', $output['title']);
        self::assertArrayNotHasKey('max', $output['title']);
        self::assertArrayNotHasKey('minLength', $output['title']);
        self::assertArrayNotHasKey('maxLength', $output['title']);
        self::assertArrayNotHasKey('description', $output['title']);
        self::assertArrayNotHasKey('options', $output['title']);
    }

    #[Test]
    public function toArrayRoundTripsSelectOptions(): void
    {
        $schema = PropSchema::fromManifest([
            'mode' => ['type' => 'select', 'default' => 'a', 'label' => 'Mode', 'options' => ['a', 'b', 'c']],
        ]);

        $output = $schema->toArray();

        self::assertSame(['a', 'b', 'c'], $output['mode']['options']);
    }

    #[Test]
    public function toArrayEmptySchemaReturnsEmptyArray(): void
    {
        $schema = new PropSchema();

        self::assertSame([], $schema->toArray());
    }

    // -----------------------------------------------------------------------
    // toFormFields()
    // -----------------------------------------------------------------------

    #[Test]
    public function toFormFieldsReturnsCorrectStructure(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int', default: 10, label: 'Item Limit'),
            'title' => new PropDefinition(name: 'title', type: 'string', default: 'Hello', label: 'Page Title'),
        ]);

        $fields = $schema->toFormFields();

        self::assertCount(2, $fields);
        self::assertSame('limit', $fields[0]['name']);
        self::assertSame('int', $fields[0]['type']);
        self::assertSame('Item Limit', $fields[0]['label']);
        self::assertSame(10, $fields[0]['value']);
    }

    #[Test]
    public function toFormFieldsFallsBackToNameWhenLabelEmpty(): void
    {
        $schema = new PropSchema([
            'count' => new PropDefinition(name: 'count', type: 'int', default: 1, label: ''),
        ]);

        $fields = $schema->toFormFields();

        self::assertSame('count', $fields[0]['label']);
    }

    #[Test]
    public function toFormFieldsIncludesOptionsForSelectType(): void
    {
        $schema = new PropSchema([
            'layout' => new PropDefinition(
                name: 'layout',
                type: 'select',
                default: 'list',
                label: 'Layout',
                options: ['list', 'grid', 'carousel'],
            ),
        ]);

        $fields = $schema->toFormFields();

        self::assertArrayHasKey('options', $fields[0]);
        self::assertSame(['list' => 'list', 'grid' => 'grid', 'carousel' => 'carousel'], $fields[0]['options']);
    }

    #[Test]
    public function toFormFieldsOmitsOptionsWhenEmpty(): void
    {
        $schema = new PropSchema([
            'title' => new PropDefinition(name: 'title', type: 'string', default: '', label: 'Title'),
        ]);

        $fields = $schema->toFormFields();

        self::assertArrayNotHasKey('options', $fields[0]);
    }

    // -----------------------------------------------------------------------
    // definitions() and has()
    // -----------------------------------------------------------------------

    #[Test]
    public function definitionsReturnsAllPropDefinitions(): void
    {
        $defs = [
            'a' => new PropDefinition(name: 'a', type: 'string'),
            'b' => new PropDefinition(name: 'b', type: 'int'),
        ];
        $schema = new PropSchema($defs);

        self::assertSame($defs, $schema->definitions());
    }

    #[Test]
    public function hasReturnsTrueForKnownProp(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int'),
        ]);

        self::assertTrue($schema->has('limit'));
    }

    #[Test]
    public function hasReturnsFalseForUnknownProp(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int'),
        ]);

        self::assertFalse($schema->has('nonexistent'));
    }

    #[Test]
    public function hasReturnsFalseOnEmptySchema(): void
    {
        $schema = new PropSchema();

        self::assertFalse($schema->has('anything'));
    }

    // -----------------------------------------------------------------------
    // resolve() passthrough — unknown keys preserved
    // -----------------------------------------------------------------------

    #[Test]
    public function resolvePreservesUnknownKeysAsPassthrough(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int', default: 5),
        ]);

        $result = $schema->resolve(['limit' => 10, 'columns' => ['Name', 'Age'], 'rows' => [['Alice', 30]]]);

        self::assertSame(10, $result['limit']);
        self::assertSame(['Name', 'Age'], $result['columns']);
        self::assertSame([['Alice', 30]], $result['rows']);
    }

    // -----------------------------------------------------------------------
    // validate() type mismatch detection
    // -----------------------------------------------------------------------

    #[Test]
    public function validateDetectsTypeMismatchForInt(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int', default: 5),
        ]);

        $errors = $schema->validate(['limit' => [1, 2, 3]]); // array is not int/numeric

        self::assertNotEmpty($errors);
        self::assertStringContainsString('limit', $errors[0]);
        self::assertStringContainsString('int', $errors[0]);
    }

    #[Test]
    public function validateDetectsTypeMismatchForBool(): void
    {
        $schema = new PropSchema([
            'enabled' => new PropDefinition(name: 'enabled', type: 'bool', default: true),
        ]);

        $errors = $schema->validate(['enabled' => 'not-a-bool']);

        self::assertNotEmpty($errors);
        self::assertStringContainsString('enabled', $errors[0]);
        self::assertStringContainsString('bool', $errors[0]);
    }

    #[Test]
    public function validateAcceptsNumericStringForInt(): void
    {
        $schema = new PropSchema([
            'limit' => new PropDefinition(name: 'limit', type: 'int', default: 5, min: 1, max: 100),
        ]);

        // Numeric string should be accepted for int type (common from form submissions)
        $errors = $schema->validate(['limit' => '42']);

        self::assertSame([], $errors);
    }

    #[Test]
    public function aSelectFieldStoresTheValueAndShowsTheText(): void
    {
        $schemas = [
            PropSchema::fromClass(CtaWidget::class),
            PropSchema::fromManifest(['bg' => ['type' => 'select', 'default' => '', 'options' => ['' => 'Default', 'primary' => 'Primary']]]),
        ];
        foreach ($schemas as $schema) {
            $field = $schema->definitions()['bg'];
            self::assertSame('Primary', $field->options['primary']);
            self::assertContains('primary', array_column($field->optionChoices(), 'value'));
            self::assertSame([], $schema->validate(['bg' => 'primary']));
            self::assertCount(1, $schema->validate(['bg' => 'Primary']));
            // Pages that were saved with the first alpha
            self::assertSame('primary', $schema->resolve(['bg' => 'Primary'])['bg']);
            self::assertSame('other', $schema->resolve(['bg' => 'other'])['bg']);
        }
    }

    #[Test]
    public function theTextsOfAListAreTheValues(): void
    {
        $choices = (new PropDefinition(name: 'layout', type: 'select', options: ['list', 'grid']))->optionChoices();

        self::assertSame(['list', 'grid'], array_column($choices, 'value'));
        self::assertSame(['list', 'grid'], array_column($choices, 'label'));
    }

    #[Test]
    public function aManifestCanNameAClassForItsChoices(): void
    {
        $schema = PropSchema::fromManifest(['competition' => ['type' => 'int', 'choices' => 'Vendor\Competitions'], 'limit' => ['type' => 'int']]);

        self::assertSame('Vendor\Competitions', $schema->definitions()['competition']->choices);
        self::assertNull($schema->definitions()['limit']->choices);
        self::assertTrue($schema->toArray()['competition']['hasChoices']);
        self::assertStringNotContainsString('Vendor', (string) json_encode($schema->toArray()));
    }
}
