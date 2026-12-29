<?php

declare(strict_types=1);

namespace Xmf\Test\Http;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Xmf\Http\Middleware\XoopsCsrfChecker;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class XoopsCsrfCheckerTest extends TestCase
{
    protected function setUp(): void
    {
        if (!class_exists('XoopsSecurity', false)) {
            // Like the class of the core: an empty token would make it look for one in the address.
            eval('class XoopsSecurity {
                public array $calls = [];
                public function check($clearIfValid = true, $token = false, $name = "XOOPS_TOKEN") {
                    $this->calls[] = [$clearIfValid, $token];
                    return $token === "valid" || $token === "";
                }
            }');
        }
    }

    public function testAsksTheSecurityClassOfThePage(): void
    {
        $GLOBALS['xoopsSecurity'] = $security = new \XoopsSecurity();
        $checker = new XoopsCsrfChecker();

        self::assertTrue($checker->check(true, 'valid'));
        self::assertFalse($checker->check(true, 'wrong'));
        self::assertSame([[true, 'valid'], [true, 'wrong']], $security->calls);
    }

    public function testAnEmptyTokenIsNeverValid(): void
    {
        $security = new \XoopsSecurity();

        self::assertFalse((new XoopsCsrfChecker($security))->check(true, ''));
        self::assertSame([], $security->calls);
    }

    public function testWithoutXoopsNoTokenIsValid(): void
    {
        unset($GLOBALS['xoopsSecurity']);

        self::assertFalse((new XoopsCsrfChecker())->check(true, 'valid'));
    }
}
