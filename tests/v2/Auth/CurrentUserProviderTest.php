<?php

declare(strict_types=1);

namespace Xmf\Test\Auth;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Auth\CurrentUserProvider;

/**
 * CurrentUserProvider abstracts $GLOBALS['xoopsUser'], whose value for an
 * anonymous visitor is the legacy empty STRING '' (not null/object). The
 * provider must tolerate that instead of fatally rejecting it.
 */
final class CurrentUserProviderTest extends TestCase
{
    #[Test]
    public function treatsGuestEmptyStringAsAnonymous(): void
    {
        // XOOPS sets $xoopsUser = '' for guests; `?? null` does NOT normalize it.
        $provider = new CurrentUserProvider('');

        self::assertNull($provider->getUser());
        self::assertSame(0, $provider->getId());
        self::assertFalse($provider->isLoggedIn());
    }

    #[Test]
    public function treatsFalseAsAnonymous(): void
    {
        $provider = new CurrentUserProvider(false);

        self::assertNull($provider->getUser());
        self::assertSame(0, $provider->getId());
    }

    #[Test]
    public function nullIsAnonymous(): void
    {
        $provider = new CurrentUserProvider(null);

        self::assertNull($provider->getUser());
        self::assertFalse($provider->isLoggedIn());
    }

    #[Test]
    public function keepsARealUserObject(): void
    {
        $user = new class {
            public function getVar(string $key): mixed
            {
                return $key === 'uid' ? 42 : null;
            }
        };

        $provider = new CurrentUserProvider($user);

        self::assertSame($user, $provider->getUser());
        self::assertSame(42, $provider->getId());
        self::assertTrue($provider->isLoggedIn());
    }
}
