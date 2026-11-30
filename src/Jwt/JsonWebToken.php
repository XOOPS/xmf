<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Jwt;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Xmf\Key\KeyAbstract;

/**
 * Basic JSON Web Token support
 *
 * @category  Xmf\Jwt\JsonWebToken
 * @package   Xmf
 * @author    Richard Griffith <richard@geekwright.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
class JsonWebToken
{
    /**
     * @var KeyAbstract
     */
    protected $key;

    /**
     * @var string
     */
    protected $algorithm = 'HS256';

    /**
     * @var array
     */
    protected $claims = array();

    /**
     * JsonWebToken constructor.
     *
     * @param KeyAbstract $key       key for signing/validating
     * @param string      $algorithm algorithm to use for signing/validating
     */
    public function __construct(KeyAbstract $key, $algorithm = 'HS256')
    {
        $this->key = $key;
        $this->setAlgorithm($algorithm);
    }

    /**
     * @param string $algorithm algorithm to use for signing/validating
     *
     * @return JsonWebToken
     *
     * @throws \DomainException
     */
    public function setAlgorithm($algorithm)
    {
        if (array_key_exists($algorithm, JWT::$supported_algs)) {
            $this->algorithm = $algorithm;
            return $this;
        }
        throw new \DomainException('Algorithm not supported');
    }

    /**
     * Decode a JWT string, validating signature and well defined registered claims,
     * and optionally validate against a list of supplied claims
     *
     * A token that cannot be decoded is not valid, whatever the reason: this
     * method returns false for it and does not throw. A key that cannot be read
     * is no fault of the token: an \Error raised while reading it is passed on.
     *
     * @param mixed              $jwtString    string containing the JWT to decode; any other value gives false
     * @param array|\Traversable $assertClaims associative array, claim => value, of claims to assert
     *
     * @return object|false
     */
    public function decode($jwtString, $assertClaims = array())
    {
        if (!is_string($jwtString) || '' === $jwtString) {
            return false;
        }
        try {
            // An empty key makes Key() throw an \InvalidArgumentException: no token is valid then.
            $key = new Key($this->key->getVerifying(), $this->algorithm);
        } catch (\Exception $e) {
            return false;
        }
        try {
            $values = JWT::decode($jwtString, $key);
        } catch (\Throwable $e) {
            // \Throwable, not \Exception: the JWT library reads the header before it
            // checks the signature, and a malformed field there (an "alg" or "kid"
            // that is no string) raises a TypeError.
            return false;
        }
        foreach ($assertClaims as $claim => $assert) {
            if (!property_exists($values, $claim)) {
                return false;
            }

            if ($values->$claim !== $assert) {
                return false;
            }
        }
        return $values;
    }

    /**
     * Create a signed token string for a payload
     *
     * @param array|\ArrayObject $payload          traversable set of claims, claim => value
     * @param int                $expirationOffset seconds from now that token will expire. If not specified,
     *                                              an "exp" claim will not be added or updated
     *
     * @return string encoded and signed jwt string
     *
     * @throws \DomainException
     * @throws \InvalidArgumentException
     * @throws \UnexpectedValueException
     */
    public function create($payload, $expirationOffset = 0)
    {
        if ((int) $expirationOffset > 0) {
            $payload['exp'] = time() + (int) $expirationOffset;
        }
        $value = JWT::encode((array) $payload, $this->key->getSigning(), $this->algorithm);
        return $value;
    }
}
