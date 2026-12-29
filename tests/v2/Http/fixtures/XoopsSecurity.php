<?php

declare(strict_types=1);

/**
 * Stand-in for the class of the core. Like there, an empty token does not mean "refused":
 * the core then looks for a token in the address.
 */
final class XoopsSecurity
{
    /** @var list<array{bool, string|false}> */
    public array $calls = [];

    public function check(bool $clearIfValid = true, string|false $token = false, string $name = 'XOOPS_TOKEN'): bool
    {
        $this->calls[] = [$clearIfValid, $token];

        return $token === 'valid' || $token === '';
    }
}
