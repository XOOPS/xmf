<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;

#[CoversClass(PathGuard::class)]
final class PathGuardTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/xmf_i18n_pathguard_' . uniqid();
        mkdir($this->root . '/sub', 0777, true);
        file_put_contents($this->root . '/sub/file.php', "<?php\nreturn [];\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->root . '/sub/file.php');
        @rmdir($this->root . '/sub');
        @rmdir($this->root);
    }

    #[Test]
    public function resolveContainsValidRelativePath(): void
    {
        $resolved = PathGuard::resolve($this->root, 'sub/file.php');
        self::assertStringEndsWith('sub/file.php', str_replace('\\', '/', $resolved));
    }

    #[Test]
    public function resolveRejectsTraversalEscapingRoot(): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve($this->root, '../../../../etc/passwd');
    }

    #[Test]
    public function resolveRejectsNulByte(): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve($this->root, "sub/file.php\0.evil");
    }

    #[Test]
    public function resolveIsWindowsCaseInsensitiveWithinContainment(): void
    {
        if ('\\' !== DIRECTORY_SEPARATOR) {
            self::markTestSkipped('Windows-only containment case-insensitivity.');
        }
        $resolved = PathGuard::resolve(strtoupper($this->root), 'sub/file.php');
        self::assertStringEndsWith('sub/file.php', str_replace('\\', '/', $resolved));
    }

    #[Test]
    public function assertExtensionRejectsDisallowedExtension(): void
    {
        $this->expectException(PathException::class);
        PathGuard::assertExtension($this->root . '/sub/file.txt', ['php']);
    }

    #[Test]
    public function assertExtensionAcceptsAllowedExtension(): void
    {
        PathGuard::assertExtension($this->root . '/sub/file.php', ['php']);
        self::assertTrue(true);
    }

    #[Test]
    public function dirnameFailsClosedOnTraversal(): void
    {
        $this->expectException(PathException::class);
        PathGuard::dirname('../evil');
    }

    #[Test]
    public function dirnameNeverRewritesUnsafeInput(): void
    {
        // A donor-style basename() rewrite would collapse this to 'evil'; the
        // fail-closed validator must THROW instead of silently rewriting.
        try {
            PathGuard::dirname('../evil');
            self::fail('Expected PathException for traversal dirname.');
        } catch (PathException) {
            self::assertTrue(true);
        }
    }

    #[Test]
    public function dirnameAcceptsSafeValue(): void
    {
        self::assertSame('my_module-1', PathGuard::dirname('my_module-1'));
    }

    #[Test]
    public function domainFailsClosedOnUppercase(): void
    {
        $this->expectException(PathException::class);
        PathGuard::domain('Main');
    }

    #[Test]
    public function domainAcceptsSafeValue(): void
    {
        self::assertSame('main', PathGuard::domain('main'));
    }

    #[Test]
    public function localeDelegatesToLocaleTagAndRejectsNonCanonicalCasing(): void
    {
        $this->expectException(PathException::class);
        PathGuard::locale('EN_us');
    }

    #[Test]
    public function localeAcceptsCanonicalTag(): void
    {
        self::assertSame('en_US', PathGuard::locale('en_US'));
    }

    #[Test]
    public function isSafeComponentIsNonThrowingProbe(): void
    {
        self::assertFalse(PathGuard::isSafeComponent('../evil'));
        self::assertFalse(PathGuard::isSafeComponent(''));
        self::assertFalse(PathGuard::isSafeComponent("evil\0"));
        self::assertFalse(PathGuard::isSafeComponent('a/b'));
        self::assertFalse(PathGuard::isSafeComponent('.'));
        self::assertFalse(PathGuard::isSafeComponent('..'));
        self::assertTrue(PathGuard::isSafeComponent('main.php'));
    }

    // ── R-02: isSafeComponent() must be the exact non-throwing twin ────────

    #[Test]
    public function isSafeComponentRejectsTrailingDotLikeTheThrowingValidators(): void
    {
        // Donor defect: isSafeComponent('english.') === true while
        // dirname('english.')/domain('english.') both throw (Windows silently
        // strips a trailing dot when resolving the path).
        self::assertFalse(PathGuard::isSafeComponent('english.'));
        self::assertFalse(PathGuard::isSafeComponent('news '));
    }

    #[Test]
    public function isSafeComponentRejectsWindowsDeviceNames(): void
    {
        foreach (['CON', 'con', 'PRN', 'AUX', 'NUL', 'COM1', 'LPT1', 'CON.php'] as $device) {
            self::assertFalse(PathGuard::isSafeComponent($device), "expected '{$device}' to be rejected");
        }
    }

    /**
     * Shared-corpus agreement test: every value in the corpus must be judged
     * identically by isSafeComponent() (non-throwing) and by dirname()
     * (throwing) wrapped in a try/catch — proving they share one predicate
     * rather than isSafeComponent() being a laxer, independently-drifted copy.
     */
    #[Test]
    public function isSafeComponentAgreesWithDirnameOverASharedCorpus(): void
    {
        // dirname() intentionally forbids '.' in its character class entirely
        // (dirnames never carry an extension), while isSafeComponent() is a
        // general flat-component probe that legitimately allows an internal
        // dot (e.g. 'main.php' — see isSafeComponentIsNonThrowingProbe()).
        // That divergence is by design, so this corpus deliberately excludes
        // dot-bearing-but-otherwise-safe values and instead proves agreement
        // on every value where dirname()'s rejection is NOT about the dot
        // character class: traversal, empty/NUL, separators, and the R-02
        // Windows-specific unsafe-name rules (trailing dot/space, device
        // names) that both validators must reject identically.
        $corpus = [
            'main', 'my_module-1', 'english', 'english.', 'news ',
            'CON', 'con', 'PRN', 'NUL', 'COM1', 'LPT9',
            '../evil', '..', '.', '', "evil\0", 'a/b', 'a\\b',
        ];

        foreach ($corpus as $value) {
            $throwingAccepts = true;
            try {
                PathGuard::dirname($value);
            } catch (PathException) {
                $throwingAccepts = false;
            }

            self::assertSame(
                $throwingAccepts,
                PathGuard::isSafeComponent($value),
                "isSafeComponent()/dirname() disagree for corpus value: " . var_export($value, true)
            );
        }
    }

    // ── R-13: resolve() must reject absolute/UNC $relative rather than
    //    silently concatenating it onto $root ─────────────────────────────

    #[Test]
    public function resolveRejectsAbsoluteDriveLetterRelative(): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve($this->root, 'C:/Windows/win.ini');
    }

    #[Test]
    public function resolveRejectsAbsoluteDriveLetterRelativeWithBackslash(): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve($this->root, 'C:\\Windows\\win.ini');
    }

    #[Test]
    public function resolveRejectsUncRelative(): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve($this->root, '\\\\server\\share\\x.php');
    }

    #[Test]
    public function resolveRejectsLeadingSlashRelative(): void
    {
        $this->expectException(PathException::class);
        PathGuard::resolve($this->root, '/etc/passwd');
    }

    // ── R-01: symlink/junction escape — real Windows junction ──────────────

    #[Test]
    public function resolveContainsNonExistentPathUnderARealSubdirectory(): void
    {
        // A file that does not exist yet, under a REAL (non-symlinked)
        // subdirectory of root, must still resolve — realpath() of the
        // target itself returns false, so the nearest existing ancestor
        // (the real 'sub' directory) is what gets containment-checked.
        $resolved = PathGuard::resolve($this->root, 'sub/does_not_exist_yet.php');
        self::assertStringEndsWith('sub/does_not_exist_yet.php', str_replace('\\', '/', $resolved));
    }

    #[Test]
    public function resolveRejectsEscapeThroughARealJunctionInsideRoot(): void
    {
        if ('\\' !== DIRECTORY_SEPARATOR) {
            self::markTestSkipped('Windows junction test.');
        }

        $outside = $this->root . '_outside_' . uniqid();
        mkdir($outside, 0777, true);
        file_put_contents($outside . '/secret.php', "<?php\nreturn ['_LEAK' => 'pwned'];\n");

        $link    = $this->root . '/escape_link';
        $linkWin = str_replace('/', '\\', $link);
        $tgtWin  = str_replace('/', '\\', $outside);

        exec('cmd /c mklink /J ' . escapeshellarg($linkWin) . ' ' . escapeshellarg($tgtWin) . ' 2>&1', $out, $rc);

        if (0 !== $rc || !is_dir($link)) {
            // Junction creation requires filesystem support this box may lack
            // (e.g. FAT-formatted temp dir); skip rather than fail spuriously.
            self::markTestSkipped('Could not create a Windows junction for the symlink-escape probe: ' . implode(' ', $out));
        }

        try {
            // The file exists (reachable through the junction) — resolve()
            // must still detect the real target escapes $root.
            $this->expectException(PathException::class);
            PathGuard::resolve($this->root, 'escape_link/secret.php');
        } finally {
            @unlink($outside . '/secret.php');
            exec('cmd /c rmdir ' . escapeshellarg($linkWin) . ' 2>&1');
            @rmdir($outside);
        }
    }

    #[Test]
    public function resolveRejectsEscapeThroughARealJunctionForANonExistentTarget(): void
    {
        if ('\\' !== DIRECTORY_SEPARATOR) {
            self::markTestSkipped('Windows junction test.');
        }

        $outside = $this->root . '_outside2_' . uniqid();
        mkdir($outside, 0777, true);

        $link    = $this->root . '/escape_link2';
        $linkWin = str_replace('/', '\\', $link);
        $tgtWin  = str_replace('/', '\\', $outside);

        exec('cmd /c mklink /J ' . escapeshellarg($linkWin) . ' ' . escapeshellarg($tgtWin) . ' 2>&1', $out, $rc);

        if (0 !== $rc || !is_dir($link)) {
            self::markTestSkipped('Could not create a Windows junction for the symlink-escape probe: ' . implode(' ', $out));
        }

        try {
            // The file does NOT exist yet — this exercises the
            // nearest-existing-ancestor walk (the junction dir itself exists
            // and resolves outside $root, so it must still be rejected).
            $this->expectException(PathException::class);
            PathGuard::resolve($this->root, 'escape_link2/not_created_yet.php');
        } finally {
            exec('cmd /c rmdir ' . escapeshellarg($linkWin) . ' 2>&1');
            @rmdir($outside);
        }
    }
}
