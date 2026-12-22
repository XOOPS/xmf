<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Xoops\Negotiation\QueryParamResolver;
use Xmf\I18n\Xoops\Negotiation\RequestContext;

// Recording xoops_setcookie() stub, guarded by function_exists() per the repo
// convention (see LegacyLanguageLoaderTest.php): tests/bootstrap.php never
// requires htdocs/include/xoopssetcookie.php, so this is the first and only
// definition under the main suite and is safe to install.
if (!function_exists('xoops_setcookie')) {
    function xoops_setcookie(
        string $name,
        ?string $value = '',
        int $expire = 0,
        ?string $path = '/',
        ?string $domain = '',
        ?bool $secure = null,
        bool $httponly = true,
        string $samesite = 'Lax'
    ): bool {
        $GLOBALS['xmf_i18n_test_cookie_calls'][] = [$name, $value];

        return true;
    }
}

#[CoversClass(QueryParamResolver::class)]
final class QueryParamResolverTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['xmf_i18n_test_cookie_calls'] = [];
    }

    private function contextForLang(?string $lang, string $method = 'POST'): RequestContext
    {
        $get = (null === $lang) ? [] : ['lang' => $lang];

        return new RequestContext($get, [], ['REQUEST_METHOD' => $method], [], null, [], false, false);
    }

    /**
     * @return array<string,array{0:?string,1:bool,2:bool,3:?string,4:?string}>
     */
    public static function langCases(): array
    {
        return [
            'installed tag is accepted'          => ['english', true, false, 'en_US', 'english'],
            'not-installed tag is rejected'       => ['klingon', true, true, null, null],
            'path traversal is rejected'          => ['../../etc', true, true, null, null],
            'disabled resolver always returns null' => ['english', false, true, null, null],
            'missing param returns null'          => [null, true, true, null, null],
        ];
    }

    #[Test]
    #[DataProvider('langCases')]
    public function resolveMatrixKeepsCurrentOnRejectionRatherThanFallingThroughToFloor(
        ?string $lang,
        bool $enabled,
        bool $expectNull,
        ?string $expectedTag,
        ?string $expectedFolder
    ): void {
        // redirect=false throughout: the resolver's own accept/redirect logic
        // is exercised separately below without ever risking header()/exit().
        $resolver = new QueryParamResolver(enabled: $enabled, persist: false, redirect: false);

        $result = $resolver->resolve($this->contextForLang($lang));

        if ($expectNull) {
            self::assertNull($result, 'A rejected/klingon/traversal/disabled ?lang= must return null (reject, keep current) rather than resolving to anything, including the floor.');

            return;
        }

        self::assertNotNull($result);
        self::assertSame($expectedTag, $result->tag);
        self::assertSame($expectedFolder, $result->legacyFolder);
        self::assertTrue($result->explicit, '?lang= acceptance must mark the candidate explicit so it wins for the whole request.');
        self::assertSame('query-param', $result->source);
    }

    #[Test]
    public function acceptedTagPersistsTheLegacyFolderInACookie(): void
    {
        $resolver = new QueryParamResolver(persist: true, redirect: false);

        $resolver->resolve($this->contextForLang('english'));

        self::assertSame([['xoops_lang', 'english']], $GLOBALS['xmf_i18n_test_cookie_calls']);
    }

    #[Test]
    public function persistFalseNeverWritesACookie(): void
    {
        $resolver = new QueryParamResolver(persist: false, redirect: false);

        $resolver->resolve($this->contextForLang('english'));

        self::assertSame([], $GLOBALS['xmf_i18n_test_cookie_calls']);
    }

    #[Test]
    public function postRequestIsAcceptedButNeverTriggersARedirect(): void
    {
        // redirect=true here, but REQUEST_METHOD=POST must short-circuit
        // maybeRedirect() before header()/exit() is ever reached — this test
        // reaching its assertions at all is the proof the process was not
        // terminated.
        $resolver = new QueryParamResolver(persist: false, redirect: true);

        $result = $resolver->resolve($this->contextForLang('english', 'POST'));

        self::assertNotNull($result);
        self::assertSame('english', $result->legacyFolder);
    }

    #[Test]
    public function malformedOverlongParamIsRejectedBeforeAnyLookup(): void
    {
        $resolver = new QueryParamResolver(redirect: false);

        $result = $resolver->resolve($this->contextForLang(str_repeat('a', 36)));

        self::assertNull($result);
    }

    #[Test]
    public function nameAndPriorityAreStable(): void
    {
        $resolver = new QueryParamResolver();

        self::assertSame('query-param', $resolver->name());
        self::assertSame(10, $resolver->priority());
    }

    // ── OPEN-REDIRECT / same-origin guard: redirectTarget() is a public
    //    static helper, exercised directly (no header()/exit() risk). ───────

    /** @return array<string,array{0:string,1:?string}> */
    public static function redirectTargetCases(): array
    {
        return [
            'protocol-relative host injection'   => ['//evil.com/x', null],
            'backslash host injection'            => ['/\\evil.com', null],
            'absolute URL with host'              => ['https://evil.com/', null],
            'percent-encoded CRLF header injection' => ["/x%0d%0aSet-Cookie:", null],
            'valid same-origin path strips lang'  => ['/x?lang=fr&a=1', (defined('XOOPS_URL') ? rtrim((string) XOOPS_URL, '/') : '') . '/x?a=1'],
            // K-05: encoded backslash variants must fail closed even though
            // the raw bytes look clean (no literal '\').
            'percent-encoded backslash'           => ['/%5cevil.test/x', null],
            'double-percent-encoded backslash'    => ['/%255cevil.test/x', null],
        ];
    }

    #[Test]
    #[DataProvider('redirectTargetCases')]
    public function redirectTargetEnforcesSameOriginFailClosed(string $requestUri, ?string $expected): void
    {
        $target = QueryParamResolver::redirectTarget(['REQUEST_URI' => $requestUri], 'lang');

        self::assertSame($expected, $target);
    }

    #[Test]
    public function redirectTargetRejectsEmptyRequestUri(): void
    {
        self::assertNull(QueryParamResolver::redirectTarget([], 'lang'));
        self::assertNull(QueryParamResolver::redirectTarget(['REQUEST_URI' => ''], 'lang'));
    }

    #[Test]
    public function redirectTargetRejectsRawControlBytes(): void
    {
        self::assertNull(QueryParamResolver::redirectTarget(['REQUEST_URI' => "/x\r\nSet-Cookie:evil"], 'lang'));
    }

    #[Test]
    public function redirectTargetStillAcceptsAnOrdinaryPercentEncodedPath(): void
    {
        // The bounded-decode guard (K-05) must only REJECT unsafe decoded
        // forms; an innocuous percent-encoded byte (a space) must still
        // resolve to a valid, same-origin target.
        $target = QueryParamResolver::redirectTarget(['REQUEST_URI' => '/x%20y?lang=fr&a=1'], 'lang');

        self::assertNotNull($target);
        self::assertStringEndsWith('/x%20y?a=1', $target);
    }

    #[Test]
    public function redirectTargetIsBuiltFromTheOriginalPathNeverTheDecodedForm(): void
    {
        // A benign double-percent-encoded byte must not have its decoded
        // form leak into the built target — the target is always built from
        // the original, validated $uri.
        $target = QueryParamResolver::redirectTarget(['REQUEST_URI' => '/x%2520y?lang=fr'], 'lang');

        self::assertNotNull($target);
        self::assertStringEndsWith('/x%2520y', $target);
    }
}
