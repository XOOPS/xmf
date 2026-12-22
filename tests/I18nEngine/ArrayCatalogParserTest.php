<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Parser\ArrayCatalogParser;
use Xmf\I18n\Parser\CatalogShape;
use Xmf\I18n\Parser\ParseException;
use Xmf\I18n\Writer\ArrayCatalogWriter;

#[CoversClass(ArrayCatalogParser::class)]
#[CoversClass(CatalogShape::class)]
#[CoversClass(ArrayCatalogWriter::class)]
final class ArrayCatalogParserTest extends TestCase
{
    private ArrayCatalogParser $parser;

    protected function setUp(): void
    {
        $this->parser = new ArrayCatalogParser();
    }

    #[Test]
    public function parsesSimpleStringMap(): void
    {
        $code = "<?php\nreturn ['_KEY' => 'Value', '_OTHER' => 'Other'];\n";
        self::assertSame(
            ['_KEY' => 'Value', '_OTHER' => 'Other'],
            $this->parser->parseCode($code)
        );
    }

    #[Test]
    public function parsesPluralMapOneLevel(): void
    {
        $code = "<?php\nreturn ['_ITEMS' => ['one' => '1 item', 'other' => '{count} items']];\n";
        self::assertSame(
            ['_ITEMS' => ['one' => '1 item', 'other' => '{count} items']],
            $this->parser->parseCode($code)
        );
    }

    #[Test]
    public function parsesStringConcatenation(): void
    {
        $code = "<?php\nreturn ['_KEY' => 'Hello ' . 'World'];\n";
        self::assertSame(['_KEY' => 'Hello World'], $this->parser->parseCode($code));
    }

    #[Test]
    public function acceptsArrayKeywordSyntax(): void
    {
        $code = "<?php\nreturn array('_KEY' => 'Value');\n";
        self::assertSame(['_KEY' => 'Value'], $this->parser->parseCode($code));
    }

    #[Test]
    public function rejectsDynamicValue(): void
    {
        $this->expectException(ParseException::class);
        $this->parser->parseCode("<?php\nreturn ['_KEY' => SOME_CONST];\n");
    }

    #[Test]
    public function rejectsNonLiteralConcatenation(): void
    {
        $this->expectException(ParseException::class);
        $this->parser->parseCode("<?php\nreturn ['_KEY' => 'a' . \$var];\n");
    }

    #[Test]
    public function rejectsMissingReturn(): void
    {
        $this->expectException(ParseException::class);
        $this->parser->parseCode("<?php\n\$x = ['_KEY' => 'Value'];\n");
    }

    #[Test]
    public function parseFileThrowsWhenMissing(): void
    {
        $this->expectException(ParseException::class);
        $this->parser->parseFile(sys_get_temp_dir() . '/xmf_i18n_missing_' . uniqid() . '.php');
    }

    #[Test]
    public function catalogShapeDropsNonStringKeysAndInvalidValues(): void
    {
        $data = [
            'good'  => 'yes',
            0       => 'dropped (non-string key)',
            'bad'   => 123,
            'map'   => ['one' => 'x', 'other' => 456, 2 => 'also-dropped'],
        ];

        self::assertSame(
            ['good' => 'yes', 'map' => ['one' => 'x']],
            CatalogShape::normalize($data)
        );
    }

    #[Test]
    public function catalogShapeNormalizeReturnsEmptyArrayForNonArrayInput(): void
    {
        self::assertSame([], CatalogShape::normalize('not-an-array'));
        self::assertSame([], CatalogShape::normalize(null));
    }

    #[Test]
    public function catalogShapeIsValidTrueForCleanShape(): void
    {
        self::assertTrue(CatalogShape::isValid(['a' => 'b']));
        self::assertFalse(CatalogShape::isValid([0 => 'x']));
    }

    #[Test]
    public function writerRoundTripThroughParser(): void
    {
        // Round-trip: a hand-authored strict_types catalog (writer-shaped output)
        // parses back to the same map without executing arbitrary code.
        $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    '_A' => 'Alpha',\n    '_B' => ['one' => '1', 'other' => '{count}'],\n];\n";

        self::assertSame(
            ['_A' => 'Alpha', '_B' => ['one' => '1', 'other' => '{count}']],
            $this->parser->parseCode($code)
        );
    }

    #[Test]
    public function writerOutputRoundTripsThroughParser(): void
    {
        $entries = [
            '_ZEBRA'   => 'Last alphabetically',
            '_APPLE'   => 'Value with \'quotes\' and \\backslash\\',
            '_ITEMS'   => ['one' => '1 item', 'other' => '{count} items'],
        ];
        $notes = ['_APPLE' => "translator note\nwith newline"];

        $writer  = new ArrayCatalogWriter();
        $code    = $writer->render($entries, $notes, 'Round-trip fixture');
        $parsed  = $this->parser->parseCode($code);

        self::assertSame(
            [
                '_APPLE' => 'Value with \'quotes\' and \\backslash\\',
                '_ITEMS' => ['one' => '1 item', 'other' => '{count} items'],
                '_ZEBRA' => 'Last alphabetically',
            ],
            $parsed
        );
    }

    #[Test]
    public function writerCommentsCannotRunAsCode(): void
    {
        $code = (new ArrayCatalogWriter())->render(
            ['_KEY' => 'Text'],
            ['_KEY' => 'see ?><?php $GLOBALS["note"] = 1; //'],
            'x */ $GLOBALS["header"] = 1; /*',
        );

        $tokens = array_filter(
            \PhpToken::tokenize($code),
            static fn(\PhpToken $token): bool => $token->is([T_CLOSE_TAG, T_INLINE_HTML, T_VARIABLE]),
        );
        self::assertSame([], $tokens);
        self::assertSame(['_KEY' => 'Text'], $this->parser->parseCode($code));
    }
}
