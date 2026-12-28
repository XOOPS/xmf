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

namespace Xmf\Http\Client;

/**
 * Requests to other servers, for addresses that come from settings, forms or other servers.
 *
 * - Only http and https, and only to addresses of the public internet ({@see PublicAddress}).
 * - The name is looked up once. The connection goes to the addresses that were checked.
 * - Redirects are not followed: the answer has the status 3xx, the caller decides.
 * - The certificate is checked, the answer has a limit in time and size.
 * - A proxy from the environment is not used, because it would look up the name again.
 *
 * Usage:
 *   $answer = (new SafeClient())->get('https://example.org/feed.json');
 *   if ($answer->isSuccess()) {
 *       $data = $answer->json();
 *   }
 *
 *   // Only this server and its subdomains:
 *   $client = new SafeClient(allowedHosts: ['api.example.org']);
 *
 *   // A server in the own network, named by the administrator of the site:
 *   $client = new SafeClient(privateHosts: ['login.intranet.example']);
 *
 * @tier     infrastructure
 * @requires PHP 8.4+, ext-curl
 */
final class SafeClient
{
    public const ERROR_URL = 'invalid_url';
    public const ERROR_HEADER = 'invalid_header';
    public const ERROR_HOST = 'host_not_allowed';
    public const ERROR_NOT_FOUND = 'host_not_found';
    public const ERROR_PRIVATE = 'private_address';
    public const ERROR_TOO_LARGE = 'too_large';
    public const ERROR_CURL = 'curl_missing';

    /** @var \Closure(string): list<string> */
    private readonly \Closure $resolver;

    /**
     * @param list<string>                         $allowedHosts empty = every public host; an entry includes its subdomains
     * @param list<string>                         $privateHosts exact names that may be in the own network. Never fill
     *                                                           this from a value that a visitor can set.
     * @param int                                  $timeout      seconds for the whole request
     * @param int                                  $maxBytes     a longer answer is refused, not cut
     * @param (\Closure(string): list<string>)|null $resolver    looks up a name; for tests
     */
    public function __construct(
        private readonly array $allowedHosts = [],
        private readonly array $privateHosts = [],
        private readonly int $timeout = 10,
        private readonly int $maxBytes = 2_000_000,
        private readonly string $userAgent = 'XOOPS-XMF/2.0',
        ?\Closure $resolver = null,
    ) {
        $this->resolver = $resolver ?? self::lookUp(...);
    }

    /**
     * @param array<string, string> $headers
     */
    public function get(string $url, array $headers = []): SafeResponse
    {
        return $this->request('GET', $url, null, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public function post(string $url, string $body, array $headers = []): SafeResponse
    {
        return $this->request('POST', $url, $body, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    private function request(string $method, string $url, ?string $body, array $headers): SafeResponse
    {
        $target = self::parse($url);
        if ($target === null) {
            return SafeResponse::failed(self::ERROR_URL);
        }
        $lines = self::headerLines($headers);
        if ($lines === null) {
            return SafeResponse::failed(self::ERROR_HEADER);
        }
        $host = $target['host'];
        if (!$this->isAllowed($host)) {
            return SafeResponse::failed(self::ERROR_HOST);
        }
        $isAddress = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $addresses = $isAddress ? [$host] : ($this->resolver)($host);
        if ($addresses === []) {
            return SafeResponse::failed(self::ERROR_NOT_FOUND);
        }
        if (!in_array($host, array_map(strtolower(...), $this->privateHosts), true)) {
            foreach ($addresses as $address) {
                if (!PublicAddress::check($address)) {
                    return SafeResponse::failed(self::ERROR_PRIVATE);
                }
            }
        }
        if (!function_exists('curl_init')) {
            return SafeResponse::failed(self::ERROR_CURL);
        }

        $answer = '';
        $tooLarge = false;
        $options = [
            CURLOPT_URL => $target['url'],
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_PROTOCOLS_STR => 'http,https',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FRESH_CONNECT => true,
            CURLOPT_FORBID_REUSE => true,
            CURLOPT_WRITEFUNCTION => function (\CurlHandle $curl, string $part) use (&$answer, &$tooLarge): int {
                if (strlen($answer) + strlen($part) > $this->maxBytes) {
                    $tooLarge = true;

                    return -1; // stops the transfer
                }
                $answer .= $part;

                return strlen($part);
            },
        ];
        if (!$isAddress) {
            $list = array_map(static fn (string $a): string => str_contains($a, ':') ? "[{$a}]" : $a, $addresses);
            $options[CURLOPT_RESOLVE] = ["{$host}:{$target['port']}:" . implode(',', $list)];
        }
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }

        $curl = curl_init();
        if (!curl_setopt_array($curl, $options)) {
            return SafeResponse::failed(curl_error($curl) ?: 'curl_options');
        }
        $done = curl_exec($curl);
        if ($tooLarge) {
            return SafeResponse::failed(self::ERROR_TOO_LARGE);
        }
        if ($done === false) {
            return SafeResponse::failed(curl_error($curl) ?: 'request_failed');
        }
        /** @var int $status */
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        return new SafeResponse($status, $answer);
    }

    /**
     * Takes the address apart and builds it again from the checked parts, so that curl
     * cannot read it in another way.
     *
     * @return array{url: string, host: string, port: int}|null
     */
    private static function parse(string $url): ?array
    {
        $url = trim($url);
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return null;
        }
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        if (!is_array($parts) || !in_array($scheme, ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        $host = self::normalizeHost($parts['host'] ?? '');
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if ($host === null || $port < 1) {
            return null;
        }

        return [
            'url' => $scheme . '://' . (str_contains($host, ':') ? "[{$host}]" : $host) . ':' . $port
                . ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : ''),
            'host' => $host,
            'port' => $port,
        ];
    }

    private static function normalizeHost(string $host): ?string
    {
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $address = substr($host, 1, -1);

            return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false ? strtolower($address) : null;
        }
        if (preg_match('/[^\x00-\x7f]/', $host)) {
            $host = function_exists('idn_to_ascii') ? (string) idn_to_ascii($host) : '';
        }
        $host = strtolower(rtrim($host, '.'));
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $host;
        }
        // "127.1", "2130706433" and "0x7f.1" are other ways to write an IPv4 address.
        if (!preg_match('/^[a-z0-9_-]+(\.[a-z0-9_-]+)*$/', $host) || preg_match('/(^|\.)(\d+|0x[0-9a-f]*)$/', $host)) {
            return null;
        }

        return $host;
    }

    private function isAllowed(string $host): bool
    {
        foreach ($this->allowedHosts as $allowed) {
            $allowed = strtolower($allowed);
            if ($host === $allowed || str_ends_with($host, '.' . $allowed)) {
                return true;
            }
        }

        return $this->allowedHosts === [];
    }

    /**
     * @param array<string, string> $headers
     *
     * @return list<string>|null null when a header could smuggle in another one
     */
    private static function headerLines(array $headers): ?array
    {
        $lines = [];
        foreach ($headers as $name => $value) {
            if (!preg_match('/^[A-Za-z0-9-]+$/', (string) $name) || strcasecmp((string) $name, 'Host') === 0 || preg_match('/[\r\n\0]/', $value)) {
                return null;
            }
            $lines[] = $name . ': ' . $value;
        }

        return $lines;
    }

    /**
     * All IPv4 and IPv6 addresses of a name.
     *
     * @return list<string>
     */
    private static function lookUp(string $host): array
    {
        $addresses = @gethostbynamel($host) ?: [];
        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
            if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                $addresses[] = $record['ipv6'];
            }
        }

        return $addresses;
    }
}
