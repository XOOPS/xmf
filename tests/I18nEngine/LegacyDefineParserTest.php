<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Parser\LegacyDefineParser;
use Xmf\I18n\Parser\ParseException;

#[CoversClass(LegacyDefineParser::class)]
final class LegacyDefineParserTest extends TestCase
{
    private LegacyDefineParser $parser;

    protected function setUp(): void
    {
        $this->parser = new LegacyDefineParser();
    }

    #[Test]
    public function parsesSimpleDefine(): void
    {
        $entries = $this->parser->parseString("<?php\ndefine('_MD_SAVE', 'Save');\n");

        self::assertCount(1, $entries);
        self::assertSame('_MD_SAVE', $entries[0]->key);
        self::assertSame('Save', $entries[0]->value);
    }

    #[Test]
    public function parsesFullyQualifiedDefine(): void
    {
        $entries = $this->parser->parseString("<?php\n\\define('_MI_XCONTACT_BLOCK_FORM', 'Contact Form Block');\n");

        self::assertCount(1, $entries);
        self::assertSame('_MI_XCONTACT_BLOCK_FORM', $entries[0]->key);
        self::assertSame('Contact Form Block', $entries[0]->value);
    }

    #[Test]
    public function skipsMethodsAndDynamicValueSuffixes(): void
    {
        $entries = $this->parser->parseString(<<<'PHP'
<?php
$object->define('_NOT_CONSTANT', 'Method');
Example::define('_ALSO_NOT_CONSTANT', 'Static method');
define('_DYNAMIC_SUFFIX', 'Prefix' . $runtime);
\DEFINE('_REAL_CONSTANT', 'Real');
PHP);
        self::assertCount(1, $entries);
        self::assertSame('_REAL_CONSTANT', $entries[0]->key);
        self::assertSame('_DYNAMIC_SUFFIX', $this->parser->skippedDynamic()[0]['name']);
    }

    #[Test]
    public function parsesMultiLineConcatenatedValue(): void
    {
        $code = "<?php\ndefine('_MD_LONG',\n    'Line one '\n    . 'Line two'\n);\n";
        $entries = $this->parser->parseString($code);

        self::assertCount(1, $entries);
        self::assertSame('Line one Line two', $entries[0]->value);
    }

    #[Test]
    public function parsesEscapedQuotes(): void
    {
        $entries = $this->parser->parseString("<?php\ndefine('_MD_QUOTE', 'It\\'s a test \"quoted\"');\n");

        self::assertCount(1, $entries);
        self::assertSame('It\'s a test "quoted"', $entries[0]->value);
    }

    #[Test]
    public function parsesDoubleQuotedEscapes(): void
    {
        $entries = $this->parser->parseString("<?php\ndefine('_MD_NL', \"Line1\\nLine2\");\n");

        self::assertCount(1, $entries);
        self::assertSame("Line1\nLine2", $entries[0]->value);
    }

    #[Test]
    public function capturesTranslatorNote(): void
    {
        $code = "<?php\n// translator: context for save button\ndefine('_MD_SAVE', 'Save');\n";
        $entries = $this->parser->parseString($code);

        self::assertCount(1, $entries);
        self::assertSame('context for save button', $entries[0]->note);
    }

    #[Test]
    public function capturesLineNumber(): void
    {
        $code = "<?php\n\n\ndefine('_MD_SAVE', 'Save');\n";
        $entries = $this->parser->parseString($code);

        self::assertCount(1, $entries);
        self::assertSame(4, $entries[0]->line);
    }

    #[Test]
    public function skipsDynamicNameDefine(): void
    {
        $code = "<?php\ndefine(\$name, 'Value');\n";
        $entries = $this->parser->parseString($code);

        self::assertCount(0, $entries);
        $skipped = $this->parser->skippedDynamic();
        self::assertCount(1, $skipped);
        self::assertSame('(dynamic)', $skipped[0]['name']);
    }

    #[Test]
    public function skipsDynamicValueDefineButKeepsParsingAfter(): void
    {
        $code = "<?php\ndefine('_MD_DYNAMIC', \$computed);\ndefine('_MD_NEXT', 'Static value');\n";
        $entries = $this->parser->parseString($code);

        self::assertCount(1, $entries);
        self::assertSame('_MD_NEXT', $entries[0]->key);

        $skipped = $this->parser->skippedDynamic();
        self::assertCount(1, $skipped);
        self::assertSame('_MD_DYNAMIC', $skipped[0]['name']);
    }

    #[Test]
    public function noteDoesNotLeakToUnrelatedDefine(): void
    {
        $code = "<?php\n// translator: for save\ndefine('_MD_SAVE', 'Save');\ndefine('_MD_CANCEL', 'Cancel');\n";
        $entries = $this->parser->parseString($code);

        self::assertCount(2, $entries);
        self::assertSame('for save', $entries[0]->note);
        self::assertNull($entries[1]->note);
    }

    #[Test]
    public function parseFileThrowsWhenMissing(): void
    {
        $this->expectException(ParseException::class);
        $this->parser->parseFile(sys_get_temp_dir() . '/xmf_i18n_missing_' . uniqid() . '.php');
    }

    #[Test]
    public function ignoresNonDefineCode(): void
    {
        $code = "<?php\n\$x = 1;\nfunction foo() { return 'bar'; }\ndefine('_MD_OK', 'Value');\n";
        $entries = $this->parser->parseString($code);

        self::assertCount(1, $entries);
        self::assertSame('_MD_OK', $entries[0]->key);
    }
}
