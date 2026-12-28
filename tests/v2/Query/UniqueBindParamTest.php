<?php

declare(strict_types=1);

namespace Xmf\Test\Query;

use PHPUnit\Framework\TestCase;
use Xmf\Query\UniqueBindParam;

final class UniqueBindParamTest extends TestCase
{
    public function testGenerateReturnsUniqueBindNames(): void
    {
        $first = UniqueBindParam::generate('status');
        $second = UniqueBindParam::generate('status');

        $this->assertNotSame($first, $second);
        $this->assertStringStartsWith('p_status_', $first);
        $this->assertStringStartsWith('p_status_', $second);
    }
}
