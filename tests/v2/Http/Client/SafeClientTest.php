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

namespace Xmf\Test\Http\Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Xmf\Http\Client\SafeClient;
use Xmf\Http\Client\SafeResponse;

/**
 * The requests go to a real server: the one built into PHP, on this computer.
 */
#[CoversClass(SafeClient::class)]
#[CoversClass(SafeResponse::class)]
#[RequiresPhpExtension('curl')]
final class SafeClientTest extends TestCase
{
    /** @var resource|null */
    private static $server;
    private static int $port = 0;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($socket);
        self::$port = (int) substr((string) strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'a'];
        $server = proc_open(
            [PHP_BINARY, '-n', '-S', '127.0.0.1:' . self::$port, __DIR__ . '/server.php'],
            [$null, $null, $null],
            $pipes,
        );
        self::assertNotFalse($server);
        self::$server = $server;
        for ($i = 0; $i < 100 && !($up = @fsockopen('127.0.0.1', self::$port)); ++$i) {
            usleep(50_000);
        }
        self::assertNotFalse($up ?? false, 'the test server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
            self::$server = null;
        }
    }

    /**
     * A client that may use the test server under the name inside.test.
     *
     * @param list<string> $addresses
     */
    private function client(int $maxBytes = 10_000, int $timeout = 5, array $addresses = ['127.0.0.1']): SafeClient
    {
        return new SafeClient(privateHosts: ['inside.test'], timeout: $timeout, maxBytes: $maxBytes, resolver: static fn (string $host): array => $addresses);
    }

    private static function url(string $path): string
    {
        return 'http://inside.test:' . self::$port . $path;
    }

    public function testGetAndTheStatusOfTheServer(): void
    {
        $answer = $this->client()->get(self::url('/echo?a=1&b=%20'), ['X-Test' => 'yes']);
        self::assertSame('', $answer->error);
        self::assertTrue($answer->isSuccess());
        $data = $answer->json();
        self::assertSame('GET', $data['method'] ?? null);
        self::assertSame('/echo?a=1&b=%20', $data['uri'] ?? null);
        self::assertSame('yes', $data['test'] ?? null);
        self::assertSame('inside.test:' . self::$port, $data['host'] ?? null);

        $answer = $this->client()->get(self::url('/status/404'));
        self::assertSame(404, $answer->status);
        self::assertSame('', $answer->error);
        self::assertFalse($answer->isSuccess());
        self::assertNull($answer->json());
    }

    public function testPostSendsTheBody(): void
    {
        foreach (['{"x":"ä"}', ''] as $body) {
            $data = $this->client()->post(self::url('/echo'), $body, ['Content-Type' => 'application/json'])->json();
            self::assertSame('POST', $data['method'] ?? null);
            self::assertSame($body, $data['body'] ?? null);
            self::assertSame('application/json', $data['type'] ?? null);
        }
    }

    public function testARedirectIsNotFollowed(): void
    {
        $answer = $this->client()->get(self::url('/redirect'));
        self::assertSame(302, $answer->status);
        self::assertFalse($answer->isSuccess());
    }

    public function testALongAnswerIsRefused(): void
    {
        self::assertSame(5000, strlen($this->client(5000)->get(self::url('/bytes/5000'))->body));
        $answer = $this->client(5000)->get(self::url('/bytes/5001'));
        self::assertSame(SafeClient::ERROR_TOO_LARGE, $answer->error);
        self::assertSame('', $answer->body);
    }

    public function testASlowServerEndsWithAnError(): void
    {
        $start = microtime(true);
        $answer = $this->client(timeout: 1)->get(self::url('/slow'));
        self::assertNotSame('', $answer->error);
        self::assertSame(0, $answer->status);
        self::assertLessThan(3, microtime(true) - $start);
    }

    public function testTheNameIsLookedUpOnceAndTheConnectionGoesThere(): void
    {
        // inside.test exists in no name server: the request can only work with the given address.
        $calls = 0;
        $client = new SafeClient(privateHosts: ['inside.test'], resolver: static function (string $host) use (&$calls): array {
            return ++$calls === 1 ? ['127.0.0.1'] : ['127.0.0.99'];
        });
        self::assertTrue($client->get(self::url('/echo'))->isSuccess());
        self::assertSame(1, $calls);
    }

    public function testAProxyFromTheEnvironmentIsNotUsed(): void
    {
        putenv('http_proxy=http://127.0.0.1:1');
        try {
            self::assertTrue($this->client()->get(self::url('/echo'))->isSuccess());
        } finally {
            putenv('http_proxy');
        }
    }

    /** @return iterable<string, array{list<string>, string}> */
    public static function lookUps(): iterable
    {
        yield 'own computer' => [['127.0.0.1'], SafeClient::ERROR_PRIVATE];
        yield 'one of several is private' => [['93.184.216.34', '10.0.0.5'], SafeClient::ERROR_PRIVATE];
        yield 'only IPv6, private' => [['::1'], SafeClient::ERROR_PRIVATE];
        yield 'IPv4 inside IPv6' => [['::ffff:127.0.0.1'], SafeClient::ERROR_PRIVATE];
        yield 'unknown name' => [[], SafeClient::ERROR_NOT_FOUND];
    }

    /** @param list<string> $addresses */
    #[DataProvider('lookUps')]
    public function testNamesThatAreRefused(array $addresses, string $error): void
    {
        $client = new SafeClient(resolver: static fn (string $host): array => $addresses);
        self::assertSame($error, $client->get(self::url('/echo'))->error);
        self::assertSame($error, $client->post(self::url('/echo'), 'x')->error);
    }

    /** @return iterable<array{string, string}> */
    public static function addresses(): iterable
    {
        foreach (
            ['', 'example.org', '//example.org/', 'ftp://example.org/', 'file:///etc/passwd', 'gopher://example.org/', 'http://', 'http:///x',
            'http://user:pass@example.org/', 'http://user@example.org/', "http://example.org/\r\nX: y", 'http://exa mple.org/', 'http://example.org\\@127.0.0.1/',
            'http://127.1/', 'http://2130706433/', 'http://0x7f000001/', 'http://0x7f.1/', 'http://0177.0.0.1/', 'http://127.0.0.01/', 'http://[::1/', 'http://[fe80::1%25eth0]/',
            'http://example.org:0/', 'http://example.org:99999/', 'http://a..b/',
            ] as $url
        ) {
            yield $url => [$url, SafeClient::ERROR_URL];
        }
        foreach (['http://127.0.0.1/', 'http://127.0.0.1./', 'https://10.1.2.3:8443/', 'http://169.254.169.254/latest/meta-data/', 'http://[::1]/', 'http://[::ffff:127.0.0.1]/', 'HTTP://192.168.0.1'] as $url) {
            yield $url => [$url, SafeClient::ERROR_PRIVATE];
        }
    }

    #[DataProvider('addresses')]
    public function testAddressesThatAreRefused(string $url, string $error): void
    {
        $client = new SafeClient(resolver: static fn (string $host): array => ['127.0.0.1']);
        self::assertSame($error, $client->get($url)->error);
    }

    public function testAllowedHosts(): void
    {
        $asked = [];
        $client = new SafeClient(allowedHosts: ['Example.org'], resolver: static function (string $host) use (&$asked): array {
            $asked[] = $host;

            return [];
        });
        foreach (['example.org', 'API.example.org', 'example.org.'] as $host) {
            self::assertSame(SafeClient::ERROR_NOT_FOUND, $client->get("https://{$host}/")->error, $host);
        }
        self::assertSame(['example.org', 'api.example.org', 'example.org'], $asked);
        foreach (['badexample.org', 'example.org.evil.test', 'evil.test'] as $host) {
            self::assertSame(SafeClient::ERROR_HOST, $client->get("https://{$host}/")->error, $host);
        }
        self::assertCount(3, $asked, 'a host that is not allowed is not even looked up');
    }

    public function testAPrivateHostIsAnExactName(): void
    {
        $client = $this->client();
        self::assertSame(SafeClient::ERROR_PRIVATE, $client->get('http://sub.inside.test:' . self::$port . '/echo')->error);
        self::assertSame(SafeClient::ERROR_PRIVATE, $client->get('http://127.0.0.1:' . self::$port . '/echo')->error);
    }

    public function testHeadersCannotAddOthers(): void
    {
        foreach ([['X-A' => "1\r\nX-B: 2"], ["X-A\r\nX-B" => '1'], ['Host' => 'other.test'], ['X A' => '1']] as $headers) {
            self::assertSame(SafeClient::ERROR_HEADER, $this->client()->get(self::url('/echo'), $headers)->error);
        }
    }
}
