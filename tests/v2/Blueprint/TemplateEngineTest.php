<?php

declare(strict_types=1);

namespace Xmf\Test\Blueprint;

use PHPUnit\Framework\TestCase;
use Xmf\Blueprint\TemplateEngine;

final class TemplateEngineTest extends TestCase
{
    private TemplateEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new TemplateEngine();
    }

    public function testSimpleVariableReplacement(): void
    {
        $result = $this->engine->render(
            'Hello, {{name}}!',
            ['name' => 'World'],
        );

        self::assertSame('Hello, World!', $result);
    }

    public function testMultipleVariables(): void
    {
        $result = $this->engine->render(
            '{{greeting}}, {{name}}! You are {{age}} years old.',
            ['greeting' => 'Hello', 'name' => 'Alice', 'age' => 30],
        );

        self::assertSame('Hello, Alice! You are 30 years old.', $result);
    }

    public function testBooleanReplacement(): void
    {
        $result = $this->engine->render(
            'Active: {{active}}, Deleted: {{deleted}}',
            ['active' => true, 'deleted' => false],
        );

        self::assertSame('Active: true, Deleted: false', $result);
    }

    public function testIntegerReplacement(): void
    {
        $result = $this->engine->render(
            'Count: {{count}}',
            ['count' => 42],
        );

        self::assertSame('Count: 42', $result);
    }

    public function testUnreplacedVariablesRemain(): void
    {
        $result = $this->engine->render(
            '{{found}} and {{missing}}',
            ['found' => 'yes'],
        );

        self::assertSame('yes and {{missing}}', $result);
    }

    public function testEmptyTemplate(): void
    {
        $result = $this->engine->render('', ['key' => 'value']);
        self::assertSame('', $result);
    }

    public function testNoVariables(): void
    {
        $result = $this->engine->render('Just plain text', []);
        self::assertSame('Just plain text', $result);
    }

    public function testBlockSection(): void
    {
        $template = <<<'TPL'
Fields:
{{#fields}}
  - {{name}}: {{type}}
{{/fields}}
Done.
TPL;

        $result = $this->engine->render($template, [
            'fields' => [
                ['name' => 'title', 'type' => 'string'],
                ['name' => 'status', 'type' => 'int'],
            ],
        ]);

        self::assertStringContainsString('- title: string', $result);
        self::assertStringContainsString('- status: int', $result);
        self::assertStringContainsString('Done.', $result);
    }

    public function testEmptyBlockSection(): void
    {
        $template = 'Before{{#items}}item{{/items}}After';
        $result = $this->engine->render($template, ['items' => []]);
        self::assertSame('BeforeAfter', $result);
    }

    public function testMissingBlockVariable(): void
    {
        $template = 'Before{{#missing}}content{{/missing}}After';
        $result = $this->engine->render($template, []);
        self::assertSame('BeforeAfter', $result);
    }

    public function testBlockWithSimpleAndBlockVars(): void
    {
        $template = 'class {{className}} { {{#fields}}{{name}}; {{/fields}}}';
        $result = $this->engine->render($template, [
            'className' => 'Post',
            'fields' => [
                ['name' => 'title'],
                ['name' => 'body'],
            ],
        ]);

        self::assertSame('class Post { title; body; }', $result);
    }

    public function testRenderFileThrowsOnMissing(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot read template file');

        $this->engine->renderFile('/nonexistent/file.tpl', []);
    }

    public function testRenderFileWorks(): void
    {
        $tmpFile = sys_get_temp_dir() . '/xmf_tpl_test_' . uniqid() . '.tpl';
        file_put_contents($tmpFile, 'Hello {{name}}!');

        try {
            $result = $this->engine->renderFile($tmpFile, ['name' => 'Test']);
            self::assertSame('Hello Test!', $result);
        } finally {
            unlink($tmpFile);
        }
    }

    public function testMultiLineTemplate(): void
    {
        $template = "line1: {{a}}\nline2: {{b}}\nline3: {{c}}";
        $result = $this->engine->render($template, ['a' => '1', 'b' => '2', 'c' => '3']);
        self::assertSame("line1: 1\nline2: 2\nline3: 3", $result);
    }

    public function testRepeatedVariable(): void
    {
        $result = $this->engine->render(
            '{{x}} and {{x}} again',
            ['x' => 'hello'],
        );

        self::assertSame('hello and hello again', $result);
    }
}
