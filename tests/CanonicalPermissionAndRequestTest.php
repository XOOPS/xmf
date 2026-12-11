<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\TestCase;
use Xmf\Request;

/**
 * Request::getStrictInt() gives a value only when it is a canonical decimal integer.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class CanonicalPermissionAndRequestTest extends TestCase
{
    public function testStrictIntegerDoesNotCoerceUntrustedValues(): void
    {
        $saved = $_GET;
        try {
            foreach (['0', '-7', '42', PHP_INT_MIN, (string) PHP_INT_MAX] as $value) {
                $_GET['number'] = $value;
                self::assertSame((int) $value, Request::getStrictInt('number', null, 'get'));
            }
            foreach (['+2', '01', '1.5', '4abc', '', ' 2', (string) PHP_INT_MAX . '0', true, []] as $value) {
                $_GET['number'] = $value;
                self::assertSame(77, Request::getStrictInt('number', 77, 'get'));
            }
            unset($_GET['number']);
            self::assertNull(Request::getStrictInt('number', null, 'get'));
        } finally {
            $_GET = $saved;
        }
    }
}
