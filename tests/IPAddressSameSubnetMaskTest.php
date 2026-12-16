<?php

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\IPAddress;

/**
 * IPAddress::sameSubnet() takes whole-number masks only. "1.5" and "24abc"
 * were read as 1 and 24 by is_numeric() + (int).
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
#[CoversClass(IPAddress::class)]
final class IPAddressSameSubnetMaskTest extends TestCase
{
    #[Test]
    public function integerMasksWorkAsBefore(): void
    {
        $ip = new IPAddress('192.168.1.10');
        self::assertTrue($ip->sameSubnet('192.168.1.99', 24, 64));
        self::assertFalse($ip->sameSubnet('192.168.2.99', 24, 64));
        self::assertTrue($ip->sameSubnet('192.168.2.99', 16, 64));
        self::assertTrue($ip->sameSubnet('10.0.0.1', 0, 64), 'mask 0 matches every address');
        self::assertTrue($ip->sameSubnet('192.168.1.10', 32, 64));
        self::assertFalse($ip->sameSubnet('192.168.1.11', 32, 64));

        $v6 = new IPAddress('2001:db8::1');
        self::assertTrue($v6->sameSubnet('2001:db8::ffff', 24, 64));
        self::assertFalse($v6->sameSubnet('2001:db9::1', 24, 64));
        self::assertTrue($v6->sameSubnet('2001:db8::1', 24, 128));
    }

    #[Test]
    public function digitStringsAreAccepted(): void
    {
        self::assertTrue((new IPAddress('192.168.1.10'))->sameSubnet('192.168.1.99', '024', '064'));
        // Configuration values arrive as strings.
        $ip = new IPAddress('192.168.1.10');
        self::assertTrue($ip->sameSubnet('192.168.1.99', '24', '64'));
        self::assertTrue((new IPAddress('2001:db8::1'))->sameSubnet('2001:db8::2', '24', '64'));
    }

    #[Test]
    public function surroundingWhitespaceIsTrimmed(): void
    {
        // Protector splits "24 / 56" with explode('/'): " 56" must keep working, or every
        // request would fail the session check (is_numeric() accepted it before).
        $ip = new IPAddress('192.168.1.10');
        self::assertTrue($ip->sameSubnet('192.168.1.99', ' 24 ', '64'));
        self::assertTrue($ip->sameSubnet('192.168.1.99', "24\n", '64'));
        self::assertFalse($ip->sameSubnet('192.168.2.99', ' 24', '64'));
        self::assertTrue((new IPAddress('2001:db8::1'))->sameSubnet('2001:db8::2', '24', ' 56'));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function badMaskProvider(): array
    {
        return [
            'too many digits' => ['0024'],
            'fraction'       => ['1.5'],
            'float'          => [1.5],
            'trailing junk'  => ['24abc'],
            'exponent'       => ['2e1'],
            'negative'       => [-1],
            'too large'      => [33],
            'empty'          => [''],
            'null'           => [null],
            'array'          => [[24]],
            'only spaces'    => ['   '],
            'inner space'    => ['2 4'],
        ];
    }

    #[Test]
    #[DataProvider('badMaskProvider')]
    public function aBadV4MaskNeverMatches(mixed $mask): void
    {
        self::assertFalse((new IPAddress('192.168.1.10'))->sameSubnet('192.168.1.10', $mask, 64));
    }

    #[Test]
    #[DataProvider('badMaskProvider')]
    public function aBadV6MaskNeverMatches(mixed $mask): void
    {
        $mask = $mask === 33 ? 129 : $mask;
        self::assertFalse((new IPAddress('2001:db8::1'))->sameSubnet('2001:db8::1', 24, $mask));
    }

    #[Test]
    public function mixedFamiliesAndBadAddressesNeverMatch(): void
    {
        self::assertFalse((new IPAddress('192.168.1.10'))->sameSubnet('2001:db8::1', 24, 64));
        self::assertFalse((new IPAddress('not-an-ip'))->sameSubnet('not-an-ip', 24, 64));
    }
}
