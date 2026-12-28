<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Key;

/**
 * Time-limited, tamper-evident signed URLs (HMAC-SHA256).
 *
 * The single most reinvented idiom across the legacy XOOPS archive — "a
 * time-limited token gating access to a resource" was written by hand
 * several times. This class replaces them:
 * a signature binds BOTH the path and every claim, so a token cannot be replayed
 * against a different resource or with altered parameters, and it expires.
 *
 * Consumers: shop paid-download links, records secure/redacted delivery,
 * eventsbook ticket + QR access, and outbound webhook callback verification.
 *
 * Signature = base64url(hmac_sha256( path "\n" canonical_query(claims+exp), secret )).
 * Verification is constant-time (hash_equals) and checks expiry.
 *
 * @tier infrastructure  @requires PHP 8.2+
 */
final readonly class SignedUrl
{
    private const SIG_PARAM = 'sig';
    private const EXP_PARAM = 'exp';

    /**
     * @param string $secret HMAC key. Obtain from Xmf\Key (see fromSigningKey()) or any
     *                        high-entropy application secret. Must be at least 16 bytes.
     */
    public function __construct(private string $secret)
    {
        if (\strlen($secret) < 16) {
            throw new \InvalidArgumentException('SignedUrl secret must be at least 16 bytes of key material.');
        }
    }

    /**
     * Build a SignedUrl from an Xmf\Key signing key (its getSigning() value is the HMAC secret).
     */
    public static function fromSigningKey(KeyAbstract $key): self
    {
        return new self((string) $key->getSigning());
    }

    /**
     * Sign a path for a limited window.
     *
     * @param string               $path   Absolute or relative URL/path WITHOUT a `sig` param
     *                                      (an existing query string is preserved and signed).
     * @param int                  $ttl    Seconds the link stays valid (must be > 0).
     * @param array<string,scalar> $claims Extra params bound into the signature (e.g. order_id, uid).
     * @param int|null             $now    Override the current time (testing); defaults to time().
     */
    public function create(string $path, int $ttl, array $claims = [], ?int $now = null): string
    {
        if ($ttl <= 0) {
            throw new \InvalidArgumentException('SignedUrl ttl must be a positive number of seconds.');
        }
        $now ??= time();

        [$basePath, $params] = $this->split($path);
        foreach ($claims as $key => $value) {
            $params[$key] = $this->scalar($key, $value);
        }
        unset($params[self::SIG_PARAM]);
        $params[self::EXP_PARAM] = (string) ($now + $ttl);

        $params[self::SIG_PARAM] = $this->sign($basePath, $params);

        return $basePath . '?' . http_build_query($params);
    }

    /**
     * Verify a signed URL. Returns the claim map (without `exp`/`sig`) when valid,
     * or null when the signature is absent/invalid or the link has expired.
     *
     * @return array<string,string>|null
     */
    public function verify(string $signedUrl, ?int $now = null): ?array
    {
        [$basePath, $params] = $this->split($signedUrl);

        $provided = $params[self::SIG_PARAM] ?? null;
        if (!\is_string($provided) || $provided === '' || !isset($params[self::EXP_PARAM])) {
            return null;
        }
        unset($params[self::SIG_PARAM]);

        $expected = $this->sign($basePath, $params);
        if (!hash_equals($expected, $provided)) {
            return null;
        }

        $exp = (int) $params[self::EXP_PARAM];
        if (($now ?? time()) > $exp) {
            return null;
        }

        unset($params[self::EXP_PARAM]);

        return array_map('strval', $params);
    }

    /**
     * Compute the canonical signature over the base path and the ordered params.
     *
     * @param array<string,string> $params must NOT contain the sig param
     */
    private function sign(string $basePath, array $params): string
    {
        ksort($params);
        $canonical = $basePath . "\n" . http_build_query($params);
        $raw = hash_hmac('sha256', $canonical, $this->secret, true);

        return $this->base64UrlEncode($raw);
    }

    /**
     * Split a URL/path into its base (scheme/host/path) and its query params.
     *
     * @return array{0:string,1:array<string,string>}
     */
    private function split(string $url): array
    {
        $queryPos = strpos($url, '?');
        if ($queryPos === false) {
            return [$url, []];
        }
        $basePath = substr($url, 0, $queryPos);
        parse_str(substr($url, $queryPos + 1), $params);

        /** @var array<string,string> $flat */
        $flat = [];
        foreach ($params as $key => $value) {
            if (\is_scalar($value)) {
                $flat[(string) $key] = (string) $value;
            }
        }

        return [$basePath, $flat];
    }

    private function scalar(string $key, mixed $value): string
    {
        if (!\is_scalar($value)) {
            throw new \InvalidArgumentException(sprintf('SignedUrl claim "%s" must be scalar.', $key));
        }

        return \is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }

    private function base64UrlEncode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
