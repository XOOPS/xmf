<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;

/**
 * Xmf\Permissions ships unchanged in XMF 1.5 (XOOPS 2.8) and XMF 2.0
 * (XOOPS 4.0), so module code moves between them without edits. Both copies
 * compare their public API with the same fixture; whichever side changes
 * first fails here until the other is updated.
 *
 * Regenerate after an intended change: XMF_UPDATE_API_FIXTURE=1 phpunit --filter PublicApiParityTest
 */
final class PublicApiParityTest extends TestCase
{
    private const FIXTURE = __DIR__ . '/fixtures/permissions-public-api.json';

    public function testPublicApiMatchesTheSharedFixture(): void
    {
        // tests/unit/Permissions in XMF 2.0, tests/Permissions in XMF 1.5
        $root = __DIR__;
        while (!is_dir($root . '/src/Permissions') && dirname($root) !== $root) {
            $root = dirname($root);
        }
        $api = self::describe($root . '/src/Permissions');
        $json = json_encode($api, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
        if (getenv('XMF_UPDATE_API_FIXTURE') === '1') {
            @mkdir(dirname(self::FIXTURE));
            file_put_contents(self::FIXTURE, $json);
        }

        self::assertFileExists(self::FIXTURE);
        self::assertSame(file_get_contents(self::FIXTURE), $json);
    }

    /** @return array<string, list<string>> class => public signatures */
    private static function describe(string $dir): array
    {
        $api = [];
        foreach (glob($dir . '/*.php') ?: [] as $file) {
            $class = 'Xmf\\Permissions\\' . basename($file, '.php');
            $reflection = new \ReflectionClass($class);
            $members = [];
            foreach ($reflection->getReflectionConstants(\ReflectionClassConstant::IS_PUBLIC) as $constant) {
                $members[] = 'const ' . $constant->getName();
            }
            foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
                $members[] = 'property ' . ($property->getType() ?? 'mixed') . ' $' . $property->getName();
            }
            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $class) {
                    continue;
                }
                $params = array_map(
                    static fn(\ReflectionParameter $p): string => ($p->getType() ?? 'mixed') . ' $' . $p->getName()
                        . ($p->isDefaultValueAvailable() ? ' = ' . var_export($p->getDefaultValue(), true) : ''),
                    $method->getParameters(),
                );
                // PHP 8.5 reports the class name where older versions report self.
                $return = (string) ($method->getReturnType() ?? 'mixed');
                $members[] = ($method->isStatic() ? 'static ' : '') . $method->getName()
                    . '(' . implode(', ', $params) . '): ' . ($return === $class ? 'self' : $return);
            }
            sort($members);
            $api[$class] = $members;
        }
        ksort($api);

        return $api;
    }
}
