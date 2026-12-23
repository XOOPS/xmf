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

namespace Xmf\I18n;

use Xmf\I18n\Catalog\CatalogResolver;
use Xmf\I18n\Catalog\DomainMap;
use Xmf\I18n\Catalog\Resolution;
use Xmf\I18n\Catalog\ResolutionSource;
use Xmf\I18n\Format\Interpolator;
use Xmf\I18n\Format\PluralForms;
use Xmf\I18n\Locale\LocaleTag;

/**
 * Frozen translation facade (static, process-wide) plus a scoped instance
 * API. `translate()` is a total function: it never throws and, on any
 * failure or before initialisation, returns the raw key untouched.
 *
 * @category  Xmf\I18n\Translation
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class Translation
{
    private static ?self $instance = null;

    /** @var callable|null Request-scoped observer; never receives interpolation parameters. */
    private static mixed $listener = null;

    private static bool $notifying = false;

    private readonly Interpolator $interpolator;

    public function __construct(
        private readonly CatalogResolver $resolver,
        private readonly LocaleContext $context,
        private readonly bool $debug = false,
    ) {
        $this->interpolator = new Interpolator();
    }

    public static function setInstance(?self $instance): void
    {
        self::$instance = $instance;
    }

    public static function getInstance(): ?self
    {
        return self::$instance;
    }

    public static function isInitialized(): bool
    {
        return null !== self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
        self::$listener = null;
        self::$notifying = false;
    }

    /** Attach diagnostics before initialization; reset() ends the observer's request lifetime. */
    public static function setListener(?callable $listener): void
    {
        self::$listener = $listener;
    }

    /** Allows an owner to detach only its own observer during shutdown. */
    public static function listener(): ?callable
    {
        return self::$listener;
    }

    /**
     * Total function: returns $key unchanged when uninitialised or on any failure.
     *
     * @param array<string,mixed> $params
     * @param string|null         $locale another locale tag for this call only
     */
    public static function translate(
        string $dirname,
        string $key,
        array $params = [],
        string $domain = 'main',
        ?int $count = null,
        ?string $locale = null,
    ): string {
        $instance = self::$instance;
        if (null === $instance) {
            return $key;
        }

        try {
            if (null !== $locale) {
                $instance = $instance->withLocale($locale);
            }

            return $instance->transFor($dirname, $key, $params, $domain, $count);
        } catch (\Throwable) {
            return $key;
        }
    }

    /** Scoped clone bound to a different locale tag; does NOT touch the static instance. */
    public function withLocale(string $tag): self
    {
        $context = $this->context->withTag($tag);

        return new self($this->resolver->withLocale($context->tag), $context, $this->debug);
    }

    public function context(): LocaleContext
    {
        return $this->context;
    }

    /**
     * @param array<string,mixed> $params
     * @throws MissingTranslationException When an explicitly installed strict observer rejects a miss.
     */
    public function transFor(
        string $dirname,
        string $key,
        array $params = [],
        string $domain = 'main',
        ?int $count = null,
    ): string {
        $domain = DomainMap::normalize($domain);

        if (null !== $count && !array_key_exists('count', $params)) {
            $params['count'] = $count;
        }

        $resolution = $this->resolver->resolve($dirname, $domain, $key, $this->context);

        if (null !== self::$listener && !self::$notifying) {
            self::$notifying = true;
            try {
                (self::$listener)($dirname, $domain, $key, $resolution, $this->context);
            } catch (MissingTranslationException $exception) {
                if (!$resolution->found()) {
                    throw $exception;
                }
            } catch (\Throwable) {
                // Optional diagnostics must not alter an otherwise successful lookup.
            } finally {
                self::$notifying = false;
            }
        }

        if (!$resolution->found()) {
            return $key;
        }

        $value = $resolution->value ?? '';

        if (PluralForms::isPlural($value) && null !== $count) {
            // The text may come from a fallback language: its plural rules apply.
            $textLocale = LocaleTag::normalize($resolution->locale) ?? $this->context->tag;
            $selected   = PluralForms::select($value, $textLocale, $count);
        } elseif (is_array($value)) {
            $selected = $value['other'] ?? array_values($value)[0] ?? '';
        } else {
            $selected = $value;
        }

        // Computed and held BEFORE the deprecation notice fires, and the
        // notice itself is never allowed to affect it — an installed error
        // handler that converts E_USER_DEPRECATED into a thrown exception
        // (e.g. an ErrorException handler) must not alter the resolved value.
        $result = $this->interpolator->interpolate($selected, $params);

        if (true === $this->debug && ResolutionSource::LegacyConstant === $resolution->source) {
            try {
                trigger_error(
                    "Translation key '{$key}' resolved via the legacy constant tier.",
                    E_USER_DEPRECATED
                );
            } catch (\Throwable) {
                // The deprecation signal must never affect the resolved value.
            }
        }

        return $result;
    }

    /**
     * Health/debug seam: resolve without translating, exposing the full trace.
     */
    public function explain(string $dirname, string $key, string $domain = 'main'): Resolution
    {
        $domain = DomainMap::normalize($domain);

        return $this->resolver->resolve($dirname, $domain, $key, $this->context);
    }
}
