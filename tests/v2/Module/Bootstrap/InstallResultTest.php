<?php

declare(strict_types=1);

namespace Xmf\Test\Module\Bootstrap;

use PHPUnit\Framework\TestCase;
use Xmf\Module\Bootstrap\InstallResult;

/**
 * @covers \Xmf\Module\Bootstrap\InstallResult
 */
final class InstallResultTest extends TestCase
{
    public function testSuccessWithoutMessage(): void
    {
        $result = InstallResult::success();

        self::assertTrue($result->isSuccess());
        self::assertSame([], $result->messages());
        self::assertSame('', $result->firstMessage());
    }

    public function testSuccessWithMessage(): void
    {
        $result = InstallResult::success('Tables created.');

        self::assertTrue($result->isSuccess());
        self::assertSame(['Tables created.'], $result->messages());
        self::assertSame('Tables created.', $result->firstMessage());
    }

    public function testFailure(): void
    {
        $result = InstallResult::failure('Column already exists.');

        self::assertFalse($result->isSuccess());
        self::assertSame(['Column already exists.'], $result->messages());
        self::assertSame('Column already exists.', $result->firstMessage());
    }

    public function testWithMessageReturnsNewInstance(): void
    {
        $original = InstallResult::success('Step 1 done.');
        $updated = $original->withMessage('Step 2 done.');

        // Original is unchanged
        self::assertCount(1, $original->messages());

        // Updated has both messages
        self::assertCount(2, $updated->messages());
        self::assertSame('Step 1 done.', $updated->messages()[0]);
        self::assertSame('Step 2 done.', $updated->messages()[1]);
    }

    public function testChainedMessages(): void
    {
        $result = InstallResult::success()
            ->withMessage('Created table xmf_posts.')
            ->withMessage('Created table xmf_categories.')
            ->withMessage('Seeded default data.');

        self::assertTrue($result->isSuccess());
        self::assertCount(3, $result->messages());
    }
}
