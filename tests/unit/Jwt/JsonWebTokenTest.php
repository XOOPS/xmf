<?php
namespace Xmf\Test\Jwt;

use Xmf\Jwt\JsonWebToken;
use Xmf\Key\ArrayStorage;
use Xmf\Key\Basic;
use Xmf\Key\KeyAbstract;
use Xmf\Key\StorageInterface;

class JsonWebTokenTest extends \PHPUnit\Framework\TestCase
{
    /** @var StorageInterface  */
    protected $storage;

    /** @var KeyAbstract  */
    protected $key;

    /**
     * @var JsonWebToken
     */
    protected $object;

    /**
     * Sets up the fixture, for example, opens a network connection.
     * This method is called before a test is executed.
     */
    protected function setUp(): void
    {
        $this->storage = new ArrayStorage();
        $this->key = new Basic($this->storage, 'testkey');
        $this->key->create();
        $this->object = new JsonWebToken($this->key);
    }

    /**
     * Tears down the fixture, for example, closes a network connection.
     * This method is called after a test is executed.
     */
    protected function tearDown(): void
    {
    }

    public function testContact()
    {
        $this->assertInstanceOf('\Xmf\Jwt\JsonWebToken', $this->object);

        $this->expectException('\DomainException');
        $actual = new JsonWebToken($this->key, 'badalgo');
    }

    public function testSetAlgorithm()
    {
        $actual = $this->object->setAlgorithm('HS512');
        $this->assertSame($this->object, $actual);

        $this->expectException('\DomainException');
        $actual = $this->object->setAlgorithm('xxxxx');
    }

    public function testCreateDecode()
    {
        $token = $this->object->create(['test' => 'create'], 6);
        $this->assertTrue(is_string($token));

        $this->assertFalse($this->object->decode($token, ['not-that-test' => 'create']));
        $this->assertFalse($this->object->decode($token, ['test' => 'notcreate']));

        $decoder = new JsonWebToken($this->key);
        $this->assertNotSame($this->object, $decoder);

        $actual = $decoder->decode($token, ['test' => 'create']);
        $this->assertTrue(is_object($actual));
        $this->assertTrue(property_exists($actual, 'exp'));
        $this->assertTrue(property_exists($actual, 'test'));

        // create expired token
        $token = $this->object->create(['test' => 'create', 'exp' => (time() - 30)]);
        $this->assertTrue(is_string($token));

        $actual = @$decoder->decode($token);
        $this->assertFalse($actual);
    }

    public function testDecodeStrictClaimComparison()
    {
        $token = $this->object->create(['uid' => 1], 60);
        $this->assertIsString($token);

        // strict match succeeds
        $result = $this->object->decode($token, ['uid' => 1]);
        $this->assertIsObject($result);
        $this->assertSame(1, $result->uid);

        // loose match that would pass with == but fails with ===
        $result = $this->object->decode($token, ['uid' => '1']);
        $this->assertFalse($result);

        $result = $this->object->decode($token, ['uid' => true]);
        $this->assertFalse($result);
    }

    /**
     * Build an unsigned token around a header, the way a client that never
     * held the key would.
     *
     * @param array<string, mixed> $header
     */
    private static function tokenWithHeader(array $header): string
    {
        $part = static fn (array $data): string => rtrim(strtr(base64_encode((string) json_encode($data)), '+/', '-_'), '=');

        return $part($header) . '.' . $part(['uid' => 1, 'exp' => time() + 60]) . '.c2lnbmF0dXJl';
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function malformedHeaderProvider(): array
    {
        return [
            'alg is a list'   => [['alg' => ['HS256'], 'typ' => 'JWT']],
            'alg is a map'    => [['alg' => ['x' => 'HS256'], 'typ' => 'JWT']],
            'kid is a list'   => [['alg' => 'HS256', 'typ' => 'JWT', 'kid' => ['k']]],
            'alg is none'     => [['alg' => 'none', 'typ' => 'JWT']],
            'alg is missing'  => [['typ' => 'JWT']],
            'alg is a number' => [['alg' => 256, 'typ' => 'JWT']],
        ];
    }

    /**
     * The JWT library reads header fields before it checks the signature, and
     * some malformed values raise a TypeError there rather than an exception.
     *
     * @param array<string, mixed> $header
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('malformedHeaderProvider')]
    public function testDecodeRejectsMalformedHeaderWithoutThrowing(array $header): void
    {
        $this->assertFalse($this->object->decode(self::tokenWithHeader($header)));
    }

    public function testDecodeRejectsGarbageWithoutThrowing(): void
    {
        foreach (['a', 'a.b', 'a.b.c', '...', "\0.\0.\0", str_repeat('x', 4096)] as $garbage) {
            $this->assertFalse($this->object->decode($garbage), var_export($garbage, true));
        }
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function notATokenProvider(): array
    {
        return [
            'empty string' => [''],
            'null'         => [null],
            'false'        => [false],
            'integer'      => [123],
            'array'        => [['a.b.c']],
            'object'       => [new \stdClass()],
        ];
    }

    /**
     * @param mixed $input
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('notATokenProvider')]
    public function testDecodeRejectsAnythingButANonEmptyString($input): void
    {
        $this->assertFalse($this->object->decode($input));
    }

    public function testDecodeStillAcceptsAValidTokenAfterRejectingBadOnes(): void
    {
        $token = $this->object->create(['uid' => 7], 60);
        $this->assertFalse($this->object->decode(self::tokenWithHeader(['alg' => ['HS256']])));

        $claims = $this->object->decode($token, ['uid' => 7]);
        $this->assertIsObject($claims);
        $this->assertSame(7, $claims->uid);
    }

    /**
     * A key that cannot be read is a fault of the site, not a token that is
     * not valid, so it is not hidden behind false.
     */
    public function testDecodeLetsAnErrorFromTheKeyThrough(): void
    {
        $token = $this->object->create(['uid' => 7], 60);
        $key = new class ($this->storage, 'testkey') extends Basic {
            public function getVerifying()
            {
                throw new \Error('key storage failed');
            }
        };

        $this->expectException(\Error::class);
        $this->expectExceptionMessage('key storage failed');
        (new JsonWebToken($key))->decode($token);
    }

    public function testDecodeWithAnEmptyKeyReturnsFalse(): void
    {
        $token = $this->object->create(['uid' => 7], 60);
        $empty = new Basic(new ArrayStorage(), 'nokey');

        $this->assertFalse((new JsonWebToken($empty))->decode($token));
    }
}
