<?php

declare(strict_types=1);

namespace Xmf\Test\Module\Bootstrap;

use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Module\Bootstrap\InstallResult;
use Xmf\Module\Bootstrap\ModuleBootstrapInterface;
use Xmf\Module\Bootstrap\ModuleBootstrapTrait;

/**
 * @covers \Xmf\Module\Bootstrap\ModuleBootstrapTrait
 */
final class ModuleBootstrapTraitTest extends TestCase
{
    public function testDefaultBootIsNoOp(): void
    {
        $bootstrap = new TestBootstrapModule();
        $container = Container::getInstance();

        // Should not throw
        $bootstrap->boot($container);

        self::assertTrue(true);
    }

    public function testDefaultInstallReturnsSuccess(): void
    {
        $bootstrap = new TestBootstrapModule();
        $module = new \XoopsModule();

        $result = $bootstrap->onInstall($module);

        self::assertTrue($result->isSuccess());
    }

    public function testDefaultUpdateReturnsSuccess(): void
    {
        $bootstrap = new TestBootstrapModule();
        $module = new \XoopsModule();

        $result = $bootstrap->onUpdate($module, '1.0.0');

        self::assertTrue($result->isSuccess());
    }

    public function testDefaultUninstallReturnsSuccess(): void
    {
        $bootstrap = new TestBootstrapModule();
        $module = new \XoopsModule();

        $result = $bootstrap->onUninstall($module);

        self::assertTrue($result->isSuccess());
    }

    public function testCustomBootRegistersServices(): void
    {
        $bootstrap = new CustomBootstrapModule();
        // Reset singleton for clean state
        $ref = new \ReflectionClass(Container::class);
        $prop = $ref->getProperty('instance');
        $prop->setValue(null, null);
        $container = Container::getInstance();

        $bootstrap->boot($container);

        self::assertTrue($container->has('custom_service'));
    }

    public function testCustomInstallReturnsMessages(): void
    {
        $bootstrap = new CustomBootstrapModule();
        $module = new \XoopsModule();

        $result = $bootstrap->onInstall($module);

        self::assertTrue($result->isSuccess());
        self::assertSame('Custom tables created.', $result->firstMessage());
    }

    public function testGetModuleDirname(): void
    {
        $bootstrap = new TestBootstrapModule();

        self::assertSame('testmod', $bootstrap->getModuleDirname());
    }
}

/**
 * Minimal implementation using all defaults.
 */
final class TestBootstrapModule implements ModuleBootstrapInterface
{
    use ModuleBootstrapTrait;

    public function getModuleDirname(): string
    {
        return 'testmod';
    }
}

/**
 * Custom implementation that overrides boot and install.
 */
final class CustomBootstrapModule implements ModuleBootstrapInterface
{
    use ModuleBootstrapTrait;

    public function getModuleDirname(): string
    {
        return 'custom';
    }

    public function boot(Container $container): void
    {
        $container->singleton('custom_service', static fn() => new \stdClass());
    }

    public function onInstall(\XoopsModule $module): InstallResult
    {
        return InstallResult::success('Custom tables created.');
    }
}
