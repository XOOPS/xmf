<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Catalog\FallbackPolicy;

#[CoversClass(FallbackPolicy::class)]
final class FallbackPolicyTest extends TestCase
{
    #[Test]
    public function chainOrdersLocaleBaseLanguagePackFallbackFloor(): void
    {
        $policy = new FallbackPolicy('en_US');

        self::assertSame(
            ['pt_BR', 'pt', 'fr_FR', 'en_US'],
            $policy->chain('pt_BR', 'fr_FR')
        );
    }

    #[Test]
    public function chainDedupesPreservingOrder(): void
    {
        $policy = new FallbackPolicy('en_US');

        // base language of en_US is 'en', packFallback null, floor is en_US -> [en_US, en]
        self::assertSame(['en_US', 'en'], $policy->chain('en_US'));
    }

    #[Test]
    public function chainDropsEmptyCandidates(): void
    {
        $policy = new FallbackPolicy('en_US');

        self::assertSame(['ja', 'en_US'], $policy->chain('ja', null));
    }

    #[Test]
    public function chainIsNeverEmpty(): void
    {
        $policy = new FallbackPolicy('en_US');

        $chain = $policy->chain('!!!invalid!!!');
        self::assertNotEmpty($chain);
        self::assertContains('en_US', $chain);
    }

    #[Test]
    public function chainUsesCustomFloor(): void
    {
        $policy = new FallbackPolicy('de_DE');

        self::assertSame(['fr_FR', 'fr', 'de_DE'], $policy->chain('fr_FR'));
    }
}
