<?php

declare(strict_types=1);

namespace Xmf\Test\Module\Discovery;

use PHPUnit\Framework\TestCase;
use Xmf\Module\Discovery\ModuleDiscovery;

final class ModuleDiscoveryTest extends TestCase
{
    public function testDiscoverReturnsEmptyForMissingDir(): void
    {
        $discovery = new ModuleDiscovery('/nonexistent/path');
        self::assertSame([], $discovery->discover());
    }

    public function testDiscoverReturnsEmptyForEmptyDir(): void
    {
        $tmpDir = sys_get_temp_dir() . '/xmf_discovery_test_' . uniqid();
        mkdir($tmpDir, 0755, true);

        try {
            $discovery = new ModuleDiscovery($tmpDir);
            self::assertSame([], $discovery->discover());
        } finally {
            rmdir($tmpDir);
        }
    }

    public function testDiscoverSkipsNonDirectories(): void
    {
        $tmpDir = sys_get_temp_dir() . '/xmf_discovery_test_' . uniqid();
        mkdir($tmpDir, 0755, true);
        file_put_contents($tmpDir . '/somefile.txt', 'not a dir');

        try {
            $discovery = new ModuleDiscovery($tmpDir);
            self::assertSame([], $discovery->discover());
        } finally {
            unlink($tmpDir . '/somefile.txt');
            rmdir($tmpDir);
        }
    }

    public function testDiscoverSkipsModulesWithoutBootstrap(): void
    {
        $tmpDir = sys_get_temp_dir() . '/xmf_discovery_test_' . uniqid();
        mkdir($tmpDir . '/mymod/src', 0755, true);
        // No bootstrap file
        file_put_contents($tmpDir . '/mymod/src/SomeOtherFile.php', '<?php class Foo {}');

        try {
            $discovery = new ModuleDiscovery($tmpDir);
            $result = $discovery->discover();
            self::assertSame([], $result);
        } finally {
            unlink($tmpDir . '/mymod/src/SomeOtherFile.php');
            rmdir($tmpDir . '/mymod/src');
            rmdir($tmpDir . '/mymod');
            rmdir($tmpDir);
        }
    }
}
