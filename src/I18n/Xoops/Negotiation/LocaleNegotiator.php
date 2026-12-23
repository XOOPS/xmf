<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

declare(strict_types=1);

namespace Xmf\I18n\Xoops\Negotiation;

/**
 * Runs the ordered chain of {@see LocaleResolverInterface} tiers and returns
 * the first accepted {@see LocaleCandidate}. Never throws, never returns
 * null — {@see FloorResolver} always answers and its candidate deliberately
 * bypasses {@see EnabledLocales::accept()}, so negotiate() always has a
 * result even in a completely empty/broken environment.
 *
 * @category  Xmf\I18n\Xoops\Negotiation\LocaleNegotiator
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class LocaleNegotiator
{
    /** @var list<LocaleResolverInterface> */
    private array $resolvers = [];

    private string $lastSource = 'floor';

    private bool $lastExplicit = false;

    public function __construct(private readonly EnabledLocales $enabled)
    {
    }

    public function addResolver(LocaleResolverInterface $resolver): void
    {
        $this->resolvers[] = $resolver;
    }

    /** @return list<LocaleResolverInterface> */
    public function resolvers(): array
    {
        return $this->resolvers;
    }

    public function negotiate(RequestContext $request): LocaleCandidate
    {
        $ranked = [];
        foreach ($this->resolvers as $index => $resolver) {
            try {
                $priority = $resolver->priority();
            } catch (\Throwable) {
                // priority() is not documented as never-throw; a resolver that
                // fails to even report its priority is dropped, never allowed
                // to break negotiation.
                continue;
            }
            $ranked[] = ['resolver' => $resolver, 'priority' => $priority, 'index' => $index];
        }

        usort($ranked, static function (array $a, array $b): int {
            $cmp = $a['priority'] <=> $b['priority'];

            return (0 !== $cmp) ? $cmp : ($a['index'] <=> $b['index']);
        });

        foreach ($ranked as $entry) {
            $resolver = $entry['resolver'];
            try {
                $candidate = $resolver->resolve($request);
            } catch (\Throwable) {
                continue;
            }

            if (null === $candidate) {
                continue;
            }

            // The floor tier is the unconditional last resort: it must never
            // be rejected by the enabled-set check (a site may not even have
            // language/english/ installed yet).
            if ($resolver instanceof FloorResolver) {
                return $this->accept($candidate);
            }

            $accepted = $this->enabled->accept($candidate);
            if (null !== $accepted) {
                return $this->accept($accepted);
            }
        }

        return $this->accept(new LocaleCandidate('en_US', 'english', 'floor'));
    }

    public function lastSource(): string
    {
        return $this->lastSource;
    }

    public function lastExplicit(): bool
    {
        return $this->lastExplicit;
    }

    private function accept(LocaleCandidate $candidate): LocaleCandidate
    {
        $this->lastSource   = $candidate->source;
        $this->lastExplicit = $candidate->explicit;

        return $candidate;
    }

    /**
     * Standard frontend chain: query > user preference > session > cookie > accept-language > config > floor.
     *
     * @param bool $redirectQuery strip ?lang= with an immediate redirect. A caller that must
     *                            act on the explicit choice after authentication (e.g. store it
     *                            as the user's preference) passes false and redirects itself.
     */
    public static function frontendChain(EnabledLocales $enabled, bool $redirectQuery = true): self
    {
        $negotiator = new self($enabled);
        $negotiator->addResolver(new QueryParamResolver(redirect: $redirectQuery, locales: $enabled));
        $negotiator->addResolver(new UserPreferenceResolver($enabled));
        $negotiator->addResolver(new SessionResolver($enabled));
        $negotiator->addResolver(new CookieResolver(locales: $enabled));
        $negotiator->addResolver(new AcceptLanguageResolver(locales: $enabled));
        $negotiator->addResolver(new ConfigDefaultResolver($enabled));
        $negotiator->addResolver(new FloorResolver());

        return $negotiator;
    }

    /**
     * Admin chain: user preference > admin cookie > config > floor. NO
     * QueryParamResolver, NO AcceptLanguageResolver, and NO frontend-cookie
     * bleed — the admin CP's language choice is deliberately isolated from
     * the public site's.
     */
    public static function adminChain(EnabledLocales $enabled): self
    {
        $negotiator = new self($enabled);
        $negotiator->addResolver(new UserPreferenceResolver($enabled));
        $negotiator->addResolver(new AdminCookieResolver(locales: $enabled));
        $negotiator->addResolver(new ConfigDefaultResolver($enabled));
        $negotiator->addResolver(new FloorResolver());

        return $negotiator;
    }
}
