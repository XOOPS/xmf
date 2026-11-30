<?php
namespace Xmf\Test\Jwt;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Xmf\Jwt\KeyFactory;
use Xmf\Jwt\JsonWebToken;
use Xmf\Jwt\TokenReader;
use Xmf\Key\ArrayStorage;
use Xmf\Key\KeyAbstract;

class TokenReaderTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var ArrayStorage
     */
    protected $storage;

    /**
     * @var KeyAbstract
     */
    protected $testKey;

    /**
     * @var string
     */
    protected $testKeyName = 'x-unit-test-key';

    /**
     * Sets up the fixture, for example, opens a network connection.
     * This method is called before a test is executed.
     */
    protected function setUp(): void
    {
        $this->storage = new ArrayStorage();
        $this->testKey = KeyFactory::build($this->testKeyName, $this->storage);
    }

    /**
     * Tears down the fixture, for example, closes a network connection.
     * This method is called after a test is executed.
     */
    protected function tearDown(): void
    {
        $this->storage->delete($this->testKeyName);
    }

    public function testFromString()
    {
        $claims = array('rat' => 'cute');
        $jwt = new JsonWebToken($this->testKey);
        $token = $jwt->create($claims);

        $actual = TokenReader::fromString($this->testKey, $token);
        foreach ($claims as $name => $value) {
            $this->assertEquals($value, $actual->$name);
        }

        $actual = TokenReader::fromString($this->testKey, $token, array('rat' => 'odd'));
        $this->assertFalse($actual);
    }

    /**
     * A token whose header a client wrote by hand: the "alg" is a list, which
     * the JWT library rejects with a TypeError rather than an exception.
     */
    private static function tokenWithMalformedHeader(): string
    {
        $part = static fn (array $data): string => rtrim(strtr(base64_encode((string) json_encode($data)), '+/', '-_'), '=');

        return $part(['alg' => ['HS256'], 'typ' => 'JWT']) . '.' . $part(['rat' => 'cute']) . '.c2lnbmF0dXJl';
    }

    public function testFromStringRejectsMalformedHeaderWithoutThrowing()
    {
        $this->assertFalse(TokenReader::fromString($this->testKey, self::tokenWithMalformedHeader()));
    }

    public function testFromCookie()
    {
        $claims = array('rat' => 'cute');
        $jwt = new JsonWebToken($this->testKey);
        $saved = $_COOKIE;
        try {
            $_COOKIE = array('remember' => $jwt->create($claims, 60));
            $actual = TokenReader::fromCookie($this->testKey, 'remember', $claims);
            $this->assertIsObject($actual);
            $this->assertSame('cute', $actual->rat);

            $this->assertFalse(TokenReader::fromCookie($this->testKey, 'remember', array('rat' => 'odd')));
            $this->assertFalse(TokenReader::fromCookie($this->testKey, 'no-such-cookie'));
        } finally {
            $_COOKIE = $saved;
        }
    }

    public function testFromCookieRejectsMalformedHeaderWithoutThrowing()
    {
        $saved = $_COOKIE;
        try {
            $_COOKIE = array('remember' => self::tokenWithMalformedHeader());
            $this->assertFalse(TokenReader::fromCookie($this->testKey, 'remember'));
        } finally {
            $_COOKIE = $saved;
        }
    }

    public function testFromRequest()
    {
        $claims = array('rat' => 'cute');
        $jwt = new JsonWebToken($this->testKey);
        $saved = $_REQUEST;
        try {
            $_REQUEST = array('token' => $jwt->create($claims, 60));
            $actual = TokenReader::fromRequest($this->testKey, 'token', $claims);
            $this->assertIsObject($actual);
            $this->assertSame('cute', $actual->rat);

            $this->assertFalse(TokenReader::fromRequest($this->testKey, 'token', array('rat' => 'odd')));
            $this->assertFalse(TokenReader::fromRequest($this->testKey, 'no-such-field'));
        } finally {
            $_REQUEST = $saved;
        }
    }

    public function testFromRequestRejectsMalformedHeaderWithoutThrowing()
    {
        $saved = $_REQUEST;
        try {
            $_REQUEST = array('token' => self::tokenWithMalformedHeader());
            $this->assertFalse(TokenReader::fromRequest($this->testKey, 'token'));
        } finally {
            $_REQUEST = $saved;
        }
    }

    #[RunInSeparateProcess]
    public function testFromHeaderRejectsMalformedHeaderWithoutThrowing()
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . self::tokenWithMalformedHeader();
        $this->assertFalse(TokenReader::fromHeader($this->testKey));
    }

    #[RunInSeparateProcess]
    public function testFromHeaderRejectsBearerWithoutAToken()
    {
        // The header is trimmed first, so "Bearer " alone is not a two-part value.
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ';
        $this->assertFalse(TokenReader::fromHeader($this->testKey));
    }

    #[RunInSeparateProcess]
    public function testFromHeaderRejectsMalformedTokenOnCustomHeader()
    {
        $_SERVER['HTTP_X_AUTH_TOKEN'] = self::tokenWithMalformedHeader();
        $this->assertFalse(TokenReader::fromHeader($this->testKey, array(), 'X-Auth-Token'));
    }

    /**
     * Test fromHeader by running in a separate process to avoid static cache issues.
     *
     * @runInSeparateProcess
     */
    public function testFromHeaderWithBearerScheme()
    {
        $claims = array('rat' => 'cute');
        $jwt = new JsonWebToken($this->testKey);
        $token = $jwt->create($claims, 60);

        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        $actual = TokenReader::fromHeader($this->testKey, $claims);
        $this->assertIsObject($actual);
        $this->assertSame('cute', $actual->rat);
    }

    /**
     * @runInSeparateProcess
     */
    public function testFromHeaderRejectsNonBearerScheme()
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic dXNlcjpwYXNz';
        $actual = TokenReader::fromHeader($this->testKey);
        $this->assertFalse($actual);
    }

    /**
     * @runInSeparateProcess
     */
    public function testFromHeaderAcceptsBareTokenOnCustomHeader()
    {
        $claims = array('rat' => 'cute');
        $jwt = new JsonWebToken($this->testKey);
        $token = $jwt->create($claims, 60);

        $_SERVER['HTTP_X_AUTH_TOKEN'] = $token;
        $actual = TokenReader::fromHeader($this->testKey, $claims, 'X-Auth-Token');
        $this->assertIsObject($actual);
        $this->assertSame('cute', $actual->rat);
    }

    /**
     * @runInSeparateProcess
     */
    public function testFromHeaderRejectsEmptyHeader()
    {
        unset($_SERVER['HTTP_AUTHORIZATION']);
        $actual = TokenReader::fromHeader($this->testKey);
        $this->assertFalse($actual);
    }

    public static function bearerPrefixProvider(): array
    {
        return array(
            'canonical' => array('Bearer '),
            'lower case' => array('bearer '),
            'upper case extra space' => array('BEARER  '),
        );
    }

    /**
     * One process per prefix: Request::getHeader() caches the header map on first use
     */
    #[DataProvider('bearerPrefixProvider')]
    #[RunInSeparateProcess]
    public function testFromHeaderAcceptsBearerTokenOnCustomHeader(string $prefix)
    {
        $claims = array('rat' => 'cute');
        $jwt = new JsonWebToken($this->testKey);
        $token = $jwt->create($claims, 60);

        $_SERVER['HTTP_X_AUTH_TOKEN'] = $prefix . $token;
        $actual = TokenReader::fromHeader($this->testKey, $claims, 'X-Auth-Token');
        $this->assertIsObject($actual, $prefix);
        $this->assertSame('cute', $actual->rat);
    }

    #[RunInSeparateProcess]
    public function testFromHeaderRejectsOtherSchemeOnCustomHeader()
    {
        $_SERVER['HTTP_X_AUTH_TOKEN'] = 'Basic dXNlcjpwYXNz';
        $this->assertFalse(TokenReader::fromHeader($this->testKey, array(), 'X-Auth-Token'));
    }
}
