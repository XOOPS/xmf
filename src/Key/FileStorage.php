<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Key;

/**
 * Xmf\Key\StorageInterface
 *
 * load a database table
 *
 * @category  Xmf\Key\FileStorage
 * @package   Xmf
 * @author    Richard Griffith <richard@geekwright.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
class FileStorage implements StorageInterface
{
    /**
     * @var string $storagePath filesystem path to storage
     */
    protected $storagePath;

    /**
     * @var string $systemSecret prefix unique to this system
     */
    protected $systemSecret;

    /**
     * @var array<string, true> the key locks this process holds, by lock file
     */
    private static array $heldLocks = [];

    /** @var array<string, int> successful repairs during synchronous validation */
    private static array $repairs = [];

    /**
     * FileStorage constructor.
     *
     * @param string|null $storagePath  filesystem path to storage (without trailing slash)
     * @param string|null $systemSecret prefix unique to this system
     */
    public function __construct($storagePath = null, $systemSecret = null)
    {
        $this->storagePath = (null === $storagePath) ? XOOPS_VAR_PATH . '/data' : $storagePath;
        $this->systemSecret = (null === $systemSecret) ? $this->generateSystemSecret() : $systemSecret;
    }

    /**
     * Build the file name that holds a key
     *
     * The name becomes part of a file name that fetch() includes as PHP, so only
     * letters, digits, dot, underscore and hyphen are accepted: a name cannot
     * hold a path separator and so cannot address another directory. The key
     * classes ({@see KeyAbstract}) reduce a name to letters, digits, underscore
     * and hyphen themselves; this check covers a direct call. On a file system
     * that ignores case, names that differ only in case are the same file. The
     * system secret is part of the same file name and is held to the same
     * characters, so a constructor argument cannot carry a path either.
     *
     * @param string|int $name key name; any other type is refused
     *
     * @return string file name
     *
     * @throws \InvalidArgumentException on a name with any other character, or an empty one,
     *                                   and on a system secret with any other character
     */
    protected function fileName($name)
    {
        // \z, not $: a trailing line feed must not pass.
        if ((!is_string($name) && !is_int($name)) || 1 !== preg_match('/^[A-Za-z0-9_.-]+\z/', (string) $name)) {
            throw new \InvalidArgumentException('Invalid key name');
        }
        if ('' !== $this->systemSecret && 1 !== preg_match('/^[A-Za-z0-9_.-]+\z/', (string) $this->systemSecret)) {
            throw new \InvalidArgumentException('Invalid system secret');
        }

        return $this->storagePath . "/{$this->systemSecret}-key-{$name}.php";
    }

    /**
     * Construct a string related to the system to make name less predictable
     *
     * @return string
     */
    protected function generateSystemSecret()
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $prefix = $db->prefix();
        $secret = md5($prefix);
        $secret = substr($secret, 8, 8);
        return $secret;
    }

    /**
     * Save key data by name, replacing a key of that name
     *
     * The key is written in full to a new file beside the key file, readable
     * and writable by its owner only (mode 0600) before any key byte goes in,
     * and that file is then renamed over the key file. A reader finds the old
     * key or the new one, never a part, and a write that fails leaves the old
     * key file as it was. The new file belongs to the user PHP runs as and has
     * mode 0600, whatever owner, group and mode the old one had. Outside
     * Windows, replace a key as the user the site's PHP runs as (the PHP-FPM
     * pool's user, or the web server's under mod_php): a key replaced by
     * another user (a command-line account, say) cannot be read by the site,
     * unless its PHP runs as root. A key file
     * that is read-only is not replaced. A symbolic link in the key file's
     * place is replaced by the key file: the key is never written to where a
     * link points, and the link's target is left as it was. On Windows,
     * chmod() only sets or clears the read-only attribute: who may read the
     * file is decided by the access list it inherits from the directory.
     *
     * The key file's directory must be writable by the user PHP runs as, also
     * to replace a key that is there: the new file is made in that directory.
     *
     * The key file is PHP that fetch() includes, so the cached copy that
     * OPcache holds is dropped. That reaches the OPcache of the running SAPI
     * only: after a key is replaced from the command line (as the site's PHP
     * user, see above), reset the site's OPcache where it runs with
     * opcache.validate_timestamps=0.
     *
     * @param string|int $name key name
     * @param string $data key data, serialized to string if required
     *
     * @return boolean true if key saved, otherwise false
     *
     * @throws \DomainException          on data that is no string, or an empty one
     * @throws \InvalidArgumentException on an unusable key name
     */
    public function save($name, $data)
    {
        if (empty($data) || !is_string($data)) {
            throw new \DomainException('Invalid key data');
        }
        $file = $this->fileName($name);
        // A reader must finish including the old target before we invalidate
        // it. A dangling link has no script to cache and needs no lock file.
        $stored = $this->isLink($file) && $this->isFileOnDisk($file)
            ? $this->underLock($file, fn (): bool => $this->replaceFile($file, $data))
            : $this->replaceFile($file, $data);
        // Also after a failure: a rename that failed late may have reached the file.
        $this->dropCachedCopy($file);
        if (!$stored) {
            trigger_error('Failed to write the key file for: ' . $name, E_USER_WARNING);
        }

        return $stored;
    }

    /**
     * Save key data by name, unless a key of that name is already stored
     *
     * Several requests can find no key at the same moment and each bring one.
     * The first to finish stores its key; the others get false and their key
     * is dropped, so a key that is already in use is never replaced. Every
     * creator publishes its key file while it holds the key's lock: with a
     * hard link, which refuses a name that is taken, or where there are none
     * (the file system has none, or PHP's link() is disabled) by moving it
     * into place once, if the name is still free. Where the lock cannot be
     * taken the call returns false, even if hard links work. The new file
     * has mode 0600, as save() writes it. The lock file stays beside the key
     * file once a key was created: removing it would let two requests hold
     * two locks for one key.
     *
     * A symbolic link in the key file's place that points to a file counts as
     * a stored key, which is kept; a link that points to no file is replaced
     * by the key file while the key's lock is held, never written through.
     * save() takes no lock: a key that it writes meanwhile can still be
     * replaced by the next save().
     *
     * @param string|int $name key name
     * @param string $data key data, serialized to string if required
     *
     * @return boolean true if this call stored the key, false if a key was already
     *                 there or the key could not be written
     *
     * @throws \DomainException          on data that is no string, or an empty one
     * @throws \InvalidArgumentException on an unusable key name
     */
    public function saveIfAbsent($name, $data)
    {
        if (empty($data) || !is_string($data)) {
            throw new \DomainException('Invalid key data');
        }
        $file = $this->fileName($name);
        $temp = null;
        $renamed = false;
        try {
            if ($this->isLink($file)) {
                if ($this->isFile($file)) {
                    return false;
                }
                $temp = $this->writeTemporary($file, $data);
                $renamed = null !== $temp && $this->replaceDanglingLink($temp, $file);
                $stored = $renamed;
            } else {
                $temp = $this->writeTemporary($file, $data);
                $stored = null !== $temp && $this->publish($temp, $file, $renamed);
            }
        } finally {
            if (!$renamed) {
                $this->discard($temp);
            }
        }
        clearstatcache(true, $file);
        if ($stored) {
            $this->dropCachedCopy($file);
        }
        if (!$stored && !$this->isFile($file)) {
            trigger_error('Failed to write the key file for: ' . $name, E_USER_WARNING);
        }

        return $stored;
    }

    /**
     * Replace a stored key that is damaged, unless another request has replaced it already
     *
     * Several requests can find the same damaged key and each set out to
     * replace it. The first to take the lock replaces it; the others find the
     * key intact once they hold the lock, and keep it, so a replacement that is
     * already in use is not replaced again. A key counts as damaged when
     * fetch() refuses it, or when $isIntact, given the stored key, does not
     * return true. A key that is missing is stored as saveIfAbsent() stores it,
     * so a key that Basic::create() stores meanwhile is kept; a storage class
     * that extends this one with a save() but no saveIfAbsent() of its own is
     * called through its save(), as Basic::create() calls it.
     *
     * Requests that check a key in different ways each keep only a key their
     * own check accepts. $isIntact runs while the lock is held. The lock is
     * held by the process, so a call made from $isIntact for the same key
     * does not wait for it. A successful nested repair wins. A call for
     * another key can wait for a request
     * that in turn waits for this one, so $isIntact must not make one.
     * $isIntact must run synchronously: fibers of one process share the lock.
     *
     * The damaged key is replaced through save(): the new key file has mode
     * 0600, a read-only key file is not replaced, and a symbolic link in the
     * key file's place is replaced by the key file. A reader finds the old
     * file or the new one.
     *
     * The lock is a file beside the key file, named like it with ".lock" in
     * place of ".php". It stays there for the next replacement, holds nothing,
     * and may be removed while no request is creating or replacing the key
     * (saveIfAbsent() takes the same lock), none waiting for it either. Where the lock
     * cannot be taken (the lock file cannot be made, or the file system has no
     * locks), the key is checked and replaced without it, and two requests can
     * then both replace the key, the later one winning. A key replaced with
     * save() or removed with delete() while this method runs can still be
     * replaced, since they do not take the lock.
     *
     * OPcache can hold a copy of the damaged file after another request has
     * replaced it. The copy is dropped first; where OPcache cannot drop it
     * (opcache.restrict_api, opcache_invalidate() disabled, a file cache
     * only), a file on disk that holds a key in the form save() writes, and
     * that $isIntact accepts, is kept although the copy is damaged. The file
     * is read only when fetch() refuses the key or $isIntact rejects it: a
     * copy that $isIntact accepts is kept without looking at the file, which
     * another request may have replaced with a key this check would reject.
     * While OPcache serves the copy, replacing the file would not change the
     * key that reads get. A storage that extends this one with a fetch() of
     * its own is judged by its fetch() alone, since its file need not hold the
     * key as fetch() returns it.
     *
     * @param string|int    $name     key name
     * @param string        $data     the new key data, serialized to string if required
     * @param callable|null $isIntact called with a stored key, tells an intact key from
     *                                a damaged one by returning true; null takes any
     *                                key fetch() returns as intact
     *
     * @return boolean true if this call stored the new key, false if the stored
     *                 key is intact or the new key could not be written
     *
     * @throws \DomainException          on data that is no string, or an empty one
     * @throws \InvalidArgumentException on an unusable key name
     */
    public function replaceIfDamaged($name, $data, ?callable $isIntact = null)
    {
        if (empty($data) || !is_string($data)) {
            throw new \DomainException('Invalid key data');
        }
        $file = $this->fileName($name);

        // Without the lock as well: the check and the replacement then run unguarded.
        return $this->underLock($file, function () use ($name, $data, $isIntact, $file): bool {
            $id = $this->lockIdentity(substr($file, 0, -strlen('.php')) . '.lock');
            $outer = !isset(self::$repairs[$id]);
            $version = self::$repairs[$id] ??= 0;
            try {
                $stored = $this->repair($file, $name, $data, $isIntact, $id, $version);
                if ($stored) {
                    ++self::$repairs[$id];
                }

                return $stored;
            } finally {
                if ($outer) {
                    unset(self::$repairs[$id]);
                }
            }
        });
    }

    private function repair(string $file, string|int $name, string $data, ?callable $isIntact, string $id, int $version): bool
    {
        // Looked at before the key is read: Basic::create() can store a key at any
        // moment, and a key read as missing must not be replaced once it is there.
        if (!$this->isTaken($file)) {
            return $this->storeIfAbsent($name, $data);
        }
        $intact = static fn ($key): bool => is_string($key) && '' !== $key
            && (null === $isIntact || true === $isIntact($key));
        // The key as it is on disk now, not as a cached copy saw it before another
        // request replaced it.
        $this->dropCachedCopy($file);
        $keep = $intact($this->quietly(fn () => $this->fetch($name))) || self::$repairs[$id] !== $version;
        // The copy may have stayed: the file itself decides. Only a key in the form
        // save() writes is read this way, so this can keep a key, never replace one,
        // and only while fetch() reads the file as this class does: the file of a
        // storage that decodes or checks keys in its own fetch() is not its key.
        if (!$keep && $this->ownMethod('fetch')) {
            $keep = $intact($this->writtenKey($file)) || self::$repairs[$id] !== $version;
        }
        if ($keep) {
            return false;
        }

        // The key may have disappeared during validation or be a dangling link.
        return $this->isFile($file) ? $this->save($name, $data) : $this->storeIfAbsent($name, $data);
    }

    /**
     * The key in a key file as save() writes it, read from the file itself and not through OPcache
     *
     * @param string $file the key file
     *
     * @return string|null the key, or null for a file that does not hold a key in that form
     */
    private function writtenKey(string $file): ?string
    {
        /** @var string|false $contents */
        $contents = $this->quietly(static fn () => file_get_contents($file));
        // What save() writes around the key: the text of a file whose key is empty, split at ''.
        [$open, $close] = explode("''", $this->contents(''), 2);
        $open .= "'";
        $close = "'" . $close;
        if (!is_string($contents) || strlen($contents) < strlen($open . $close)) {
            return null;
        }
        if (!str_starts_with($contents, $open) || !str_ends_with($contents, $close)) {
            return null;
        }
        // var_export() escapes the backslash and the single quote, and writes a NUL byte
        // as ' . "\0" . '; whatever was decoded must give back the very same file.
        $key = strtr(substr($contents, strlen($open), -strlen($close)), [
            '\\\\'              => '\\',
            "\\'"               => "'",
            "' . \"\\0\" . '"   => "\0",
        ]);

        return $this->contents($key) === $contents ? $key : null;
    }

    /**
     * Store a key where there is none, through the subclass's own save() if it has one
     *
     * A storage class that extends this one and does more in save() than this
     * class does, without saveIfAbsent() of its own, is called through save(),
     * as Basic::create() calls it.
     *
     * @param string|int $name key name
     * @param string $data key data
     *
     * @return bool true if this call stored the key
     */
    private function storeIfAbsent($name, string $data): bool
    {
        if ($this->ownMethod('save') || !$this->ownMethod('saveIfAbsent')) {
            return $this->saveIfAbsent($name, $data);
        }

        return $this->save($name, $data);
    }

    /**
     * Whether a method is this class's own, not one that a storage extending it overrides
     *
     * @param string $method the method name
     *
     * @return bool
     */
    private function ownMethod(string $method): bool
    {
        return self::class === (new \ReflectionMethod(static::class, $method))->class;
    }

    /**
     * Whether a file is there now, where the key file or the link in its place points
     *
     * @param string $file the key file
     *
     * @return bool
     *
     * @phpstan-impure
     */
    private function isFile(string $file): bool
    {
        clearstatcache(true, $file);

        // Preserve any target, including directories. OPcache can answer file_exists() from memory.
        return function_exists('stat')
            ? false !== $this->quietly(static fn () => stat($file))
            : (!function_exists('file_exists') || file_exists($file));
    }

    /**
     * Whether a symbolic link stands in the key file's place now
     *
     * @param string $file the key file
     *
     * @return bool
     *
     * @phpstan-impure
     */
    private function isLink(string $file): bool
    {
        clearstatcache(true, $file);

        return is_link($file);
    }

    /**
     * Whether a regular file is on disk where the key file, or the link in its place, points
     *
     * is_file() looks first, with its own warnings (an open_basedir refusal, say). With
     * opcache.enable_file_override it answers from OPcache, also for a key file deleted
     * since OPcache cached it, so a yes is confirmed with stat(), which asks the disk.
     * Where disable_functions names one of them, the other decides alone. Where it names
     * both, no file is seen, unless $blind is given: then file_exists() decides, and where
     * it is disabled as well, $blind is the answer.
     *
     * @param string    $file  the key file
     * @param bool|null $blind for a write: the answer when nothing can look
     *
     * @return bool
     *
     * @phpstan-impure
     */
    private function isFileOnDisk(string $file, ?bool $blind = null): bool
    {
        // A function named in disable_functions does not exist, and calling it throws.
        $canLook = function_exists('is_file');
        if ($canLook && !is_file($file)) {
            return false;
        }
        if (!function_exists('stat')) {
            if ($canLook || null === $blind) {
                return $canLook;
            }

            return function_exists('file_exists') ? file_exists($file) : $blind;
        }
        // stat() warns for a name that is free: the file is gone and OPcache holds a copy.
        $stat = $this->quietly(static fn () => stat($file));

        return is_array($stat) && 0100000 === ($stat['mode'] & 0170000);
    }

    /**
     * Run a call while this process holds the lock that guards a key
     *
     * The lock is held by the process: a call made while it is held, through
     * this storage or another one for the same directory, runs at once and does
     * not wait for a lock it holds itself. flock() would make it wait, since a
     * second handle on the lock file is a second lock.
     *
     * @param string   $file the key file
     * @param callable $call called with true when the lock is held, false when it cannot be taken
     *
     * @return mixed what the call returned
     *
     * @phpstan-template T
     * @phpstan-param callable(bool): T $call
     * @phpstan-return T
     */
    private function underLock(string $file, callable $call)
    {
        $lockFile = substr($file, 0, -strlen('.php')) . '.lock';
        if (isset(self::$heldLocks[$this->lockIdentity($lockFile)])) {
            return $call(true);
        }
        $lock = $this->lock($lockFile);
        if (null === $lock) {
            return $call(false);
        }
        // taken after the open: the file exists now, whoever created it and in whichever case
        $held = $this->lockIdentity($lockFile);
        self::$heldLocks[$held] = true;
        try {
            return $call(true);
        } finally {
            unset(self::$heldLocks[$held]);
            $this->unlock($lock);
        }
    }

    /**
     * The file a lock is held on, the same for every spelling of its path
     *
     * realpath() resolves the folder and any link, and gives the name on disk, so key names
     * that differ only in case name one lock where file names ignore case ("Key" and "key"
     * on Windows). A lock file that does not exist (none can be held on it) keeps its name.
     *
     * @param string $lockFile the lock file
     *
     * @return string the lock's identity in the held-lock list
     */
    private function lockIdentity(string $lockFile): string
    {
        $real = $this->quietly(static fn () => realpath($lockFile));
        if (is_string($real)) {
            return $real;
        }
        $directory = $this->quietly(static fn () => realpath(dirname($lockFile)));

        return (is_string($directory) ? $directory : dirname($lockFile)) . '/' . basename($lockFile);
    }

    /**
     * Take a lock file, waiting for it
     *
     * @param string $lockFile the lock file
     *
     * @return resource|null the open lock file, or null if the lock cannot be taken
     */
    private function lock(string $lockFile)
    {
        // A function named in disable_functions does not exist, and calling it throws.
        if (!function_exists('flock') || !function_exists('fopen')) {
            return null;
        }

        /** @var resource|null $lock */
        $lock = $this->quietly(static function () use ($lockFile) {
            $handle = fopen($lockFile, 'c');
            if (false === $handle) {
                return null;
            }
            if (!flock($handle, LOCK_EX)) {
                fclose($handle);

                return null;
            }

            return $handle;
        });

        return $lock;
    }

    /**
     * Release a lock that lock() took
     *
     * @param resource $lock the open lock file
     *
     * @return void
     */
    private function unlock($lock): void
    {
        $this->quietly(static function () use ($lock): void {
            flock($lock, LOCK_UN);
            fclose($lock);
        });
    }

    /**
     * Drop the copy of a key file that OPcache may hold
     *
     * fetch() reads a key by including its file, so OPcache can keep a copy
     * of a file that has changed or gone since. Without timestamp validation
     * that copy would be served until the cache is reset.
     *
     * @param string $file the key file
     *
     * @return void
     */
    private function dropCachedCopy(string $file): void
    {
        if (function_exists('opcache_invalidate')) {
            // opcache.restrict_api makes the call warn, with the path of the calling script.
            $this->quietly(static fn () => opcache_invalidate($file, true));
        }
    }

    /**
     * Whether OPcache holds a copy of a key file
     *
     * @param string $file the key file
     *
     * @return bool
     */
    private function isCached(string $file): bool
    {
        return function_exists('opcache_is_script_cached')
            && true === $this->quietly(static fn () => opcache_is_script_cached($file));
    }

    /**
     * The text of a key file
     *
     * @param string $data key data
     *
     * @return string PHP code that returns the key
     */
    private function contents(string $data): string
    {
        return "<?php\n//**Warning** modifying this file will break things!\n"
               . 'return ' . var_export($data, true) . ";\n";
    }

    /**
     * Write a complete key file and move it over the key file, link or file, that is there
     *
     * @param string $file the key file
     * @param string $data key data
     *
     * @return bool true if the key file now holds the key
     */
    private function replaceFile(string $file, string $data): bool
    {
        clearstatcache(true, $file);
        // A rename replaces a read-only file on most systems, but the file says it must not change.
        // Where nothing can look, a file that may be there is taken as there: fail closed.
        if (!is_link($file) && $this->isFileOnDisk($file, true) && !is_writable($file)) {
            return false;
        }
        $temp = $this->writeTemporary($file, $data);
        if (null === $temp) {
            return false;
        }
        $renamed = false;
        try {
            // After rename the key path can no longer identify the old link target.
            if ($this->isLink($file)) {
                $this->dropCachedCopy($file);
            }

            $renamed = $this->moveOver($temp, $file);

            return $renamed;
        } finally {
            if (!$renamed) {
                $this->discard($temp);
            }
        }
    }

    /**
     * Rename a complete temporary file over the key file
     *
     * On Windows a rename over a file that another request has open fails for
     * a moment, so it is tried a few times there. This replaces whatever is
     * there: only a deliberate replacement uses it.
     *
     * @param string $temp the temporary file
     * @param string $file the key file
     *
     * @return bool true if the temporary file now holds the key file's name
     */
    private function moveOver(string $temp, string $file): bool
    {
        // A function named in disable_functions does not exist: no attempt can succeed.
        if (!function_exists('rename')) {
            return false;
        }
        // Without usleep() (named in disable_functions) there is no pause to wait with: one attempt.
        $attempts = '\\' === DIRECTORY_SEPARATOR && function_exists('usleep') ? 5 : 1;
        for ($attempt = 1; $attempt <= $attempts; ++$attempt) {
            if ($this->rename($temp, $file)) {
                return true;
            }
            if ($attempt < $attempts) {
                usleep(20000 * $attempt);
            }
        }

        return false;
    }

    /**
     * Rename a file once, without letting PHP's warning out
     *
     * @param string $from the file
     * @param string $to   its new name
     *
     * @return bool true if renamed
     */
    private function rename(string $from, string $to): bool
    {
        // A function named in disable_functions does not exist, and calling it throws.
        return function_exists('rename') && $this->quietly(static fn (): bool => rename($from, $to));
    }

    /**
     * Run file calls without letting their PHP warnings out
     *
     * PHP's warnings of the file functions carry the full path, and an error
     * handler that throws even for a suppressed warning would end the request
     * with one. The callers report a failure by their return value instead.
     *
     * @param callable $call the file calls
     *
     * @return mixed what the calls returned
     *
     * @phpstan-template T
     * @phpstan-param callable(): T $call
     * @phpstan-return T
     */
    private function quietly(callable $call)
    {
        set_error_handler(static fn (): bool => true);
        try {
            return $call();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Give a complete temporary file the name of the key file, unless that name is taken
     *
     * A lockless creator could publish between another creator's last
     * check and rename, even when hard links work here.
     *
     * @param string $temp    the temporary file
     * @param string $file    the key file
     * @param bool   $renamed set when publication consumed the temporary name
     *
     * @return bool true if the temporary file now holds the key file's name
     */
    private function publish(string $temp, string $file, bool &$renamed): bool
    {
        // A key that is there already needs no lock, and no lock file is made for it.
        if ($this->isTaken($file)) {
            return false;
        }

        return $this->underLock($file, function (bool $locked) use ($temp, $file, &$renamed): bool {
            if (!$locked) {
                return false;
            }
            $linked = $this->link($temp, $file);
            $renamed = !$linked && !$this->isTaken($file) && $this->rename($temp, $file);

            return $linked || $renamed;
        });
    }

    /**
     * Give a file a second name with a hard link, without letting PHP's warning out
     *
     * @param string $temp the file
     * @param string $file the second name
     *
     * @return bool true if linked
     */
    private function link(string $temp, string $file): bool
    {
        // A name another request took is an outcome here, not a fault. A function named
        // in disable_functions does not exist, and calling it throws.
        return function_exists('link') && $this->quietly(static fn (): bool => link($temp, $file));
    }

    /**
     * Rename a complete temporary file over a symbolic link that points to no file
     *
     * Only while the key's lock is held, and only if the link still points to
     * no file: a key that another request stored meanwhile is kept.
     *
     * @param string $temp the temporary file
     * @param string $file the key file, a link to no file when looked at
     *
     * @return bool true if the temporary file now holds the key file's name
     */
    private function replaceDanglingLink(string $temp, string $file): bool
    {
        return $this->underLock($file, fn (bool $locked): bool => $locked
            && $this->isLink($file)
            && !$this->isFile($file)
            && $this->rename($temp, $file));
    }

    /**
     * Whether anything holds the key file's name now: a file, or a symbolic link
     *
     * Another request can take the name between two calls, so the answer can
     * change while nothing in this process changes it.
     *
     * @param string $file the key file
     *
     * @return bool
     *
     * @phpstan-impure
     */
    private function isTaken(string $file): bool
    {
        // A function named in disable_functions does not exist, and calling it throws.
        // Without lstat(), check the target and link separately.
        if (!function_exists('lstat')) {
            return $this->isFile($file) || $this->isLink($file);
        }

        // Another request can have made the file since PHP last looked.
        clearstatcache(true, $file);

        // The entry itself, a link included, and from the disk: with
        // opcache.enable_file_override, file_exists() says a deleted key file that
        // OPcache still holds is there. lstat() warns for a name that is free.
        return false !== $this->quietly(static fn () => lstat($file));
    }

    /** tempnam() closes its file. Only reopen it in a directory controlled by this account. */
    private static function canStagePrivately(string $dir): bool
    {
        clearstatcache(true, $dir);
        $entry = function_exists('lstat') ? lstat($dir) : false;

        return false !== $entry && ($entry['mode'] & 0170000) === 0040000
            && ($entry['mode'] & 0022) === 0
            && function_exists('posix_geteuid') && $entry['uid'] === posix_geteuid()
            && is_writable($dir);
    }

    /** Create an owner-only staging file without changing a shared process umask. */
    private static function createPrivateStage(string $temp): bool
    {
        $dir = dirname($temp);
        if (!function_exists('tempnam') || !function_exists('rename') || !self::canStagePrivately($dir)) {
            return false;
        }
        $empty = tempnam($dir, 'xmf');
        if (false === $empty) {
            return false;
        }
        // Reject tempnam's system-temp fallback before writing any data.
        $created = dirname($empty) === $dir && rename($empty, $temp);
        if (!$created && function_exists('unlink')) {
            unlink($empty);
        }

        return $created;
    }

    /**
     * Write the contents of a key file under a temporary name beside it
     *
     * The file is made in the storage directory as its real path gives it,
     * never anywhere else: a directory that does not resolve gives no file.
     * It is created new (a name that is taken, a symbolic link included, is
     * refused) and, where PHP runs one request per process, owner-only from
     * the start: the umask is narrowed to 0077 while it is created, so no
     * other user can open it before its mode is set. The umask belongs to the
     * process, and on a thread-safe build (PHP_ZTS) requests can run as
     * threads of one process, where changing it would reach the others; there
     * it is left alone. On POSIX without a private umask, tempnam() creates
     * an owner-only empty file. This requires a directory owned by the PHP
     * account with no group or other write access. Windows inherits the directory ACL.
     * Mode 0600 is then set before any key byte is written, and a mode that
     * cannot be set gives no file. Its name ends in ".php" as the key
     * file's does: a web server that serves this directory runs such a file
     * and shows nothing, where it would send a file of another type as text.
     *
     * @param string $file the key file
     * @param string $data key data
     *
     * @return string|null the temporary file, or null if it could not be written in full
     */
    private function writeTemporary(string $file, string $data): ?string
    {
        // A function named in disable_functions does not exist, and calling it throws.
        if (!function_exists('fopen') || !function_exists('fwrite')) {
            return null;
        }
        $directory = $this->quietly(static fn () => realpath(dirname($file)));
        if (!is_string($directory) || !is_dir($directory)) {
            return null;
        }
        $contents = $this->contents($data);
        // Short and of one length, whatever the key name: no key file is named like this.
        $temp = $directory . '/' . bin2hex(random_bytes(8)) . '-key.tmp.php';

        $created = false;
        $complete = false;
        try {
            $complete = $this->quietly(static function () use ($temp, $contents, &$created): bool {
                // Not on Windows, where the umask protects nothing, and not on a thread-safe
                // build, where other requests can share the process. A function named in
                // disable_functions does not exist, and calling it throws.
                $umask = ('\\' !== DIRECTORY_SEPARATOR && !PHP_ZTS && function_exists('umask')) ? umask(0077) : null;
                $handle = false;
                try {
                    if (null === $umask && '\\' !== DIRECTORY_SEPARATOR) {
                        $created = self::createPrivateStage($temp);
                    } else {
                        $handle = fopen($temp, 'x');
                        $created = false !== $handle;
                    }
                } finally {
                    if (null !== $umask) {
                        umask($umask);
                    }
                }
                try {
                    // A restrictive umask can remove owner write access even from tempnam().
                    if (!$created || !function_exists('chmod') || !chmod($temp, 0600)) {
                        return false;
                    }
                    if (false === $handle) {
                        $handle = fopen($temp, 'r+b');
                    }
                    if (false === $handle) {
                        return false;
                    }
                    $written = fwrite($handle, $contents);

                    // fclose() reports no failure of its own; fsync() makes a file system that
                    // holds back a write error (a full disk, a quota) report it here.
                    return strlen($contents) === $written && (!function_exists('fsync') || fsync($handle));
                } finally {
                    if (false !== $handle) {
                        fclose($handle);
                    }
                }
            });
        } finally {
            // Outside quietly(), so a file that cannot be removed is still reported; and
            // only a file this call created, also when a write call threw.
            if ($created && !$complete) {
                $this->discard($temp);
            }
        }

        return $complete ? $temp : null;
    }

    /**
     * Remove a temporary name this write created and did not consume by rename
     *
     * @param string|null $temp the temporary file
     *
     * @return void
     */
    private function discard(?string $temp): void
    {
        if (null === $temp || (function_exists('unlink') && $this->quietly(static fn () => unlink($temp)))) {
            return;
        }
        // A failed stat cannot distinguish a missing file from an inaccessible one.
        // Only a directory listing can confirm another process removed the name.
        clearstatcache(true, $temp);
        $name = basename($temp);
        $entries = function_exists('scandir')
            ? $this->quietly(static fn () => scandir(dirname($temp), SCANDIR_SORT_NONE))
            : false;
        if (false === $entries || in_array($name, $entries, true)) {
            trigger_error('Failed to remove the temporary key file ' . $name, E_USER_WARNING);
        }
    }

    /**
     * Fetch key data by name
     *
     * A key that is not there gives false without a warning: no file, or a
     * symbolic link to no file. A key file holds a string that is not empty.
     * A file that gives anything else is no key: an empty file, which an
     * interrupted write can leave behind, is included as int 1, and that must
     * not be read as the key "1". A file cut off inside the key does not
     * parse, and a file whose code throws an Error as it runs gives no key
     * either. When such a read came from a copy that OPcache holds, the copy
     * is dropped and the file read once more, since the file itself can have
     * been repaired meanwhile. A file deleted between the look and the read
     * still raises PHP's warning.
     *
     * @param string|int $name key name
     *
     * @return string|false key data (possibly serialized) or false on error
     *
     * @throws \InvalidArgumentException on an unusable key name
     */
    public function fetch($name)
    {
        $file = $this->fileName($name);
        // Coordinate the entire include (including a retry) with rotation.
        // Ordinary keys retain their lock-free read path.
        if (function_exists('is_link') && $this->isLink($file) && $this->isFileOnDisk($file)) {
            return $this->underLock($file, fn () => $this->readKey($file));
        }

        return $this->readKey($file);
    }

    /** @return string|false */
    private function readKey(string $file)
    {
        $data = $this->includeKey($file);
        if (false === $data && $this->isCached($file)) {
            $this->dropCachedCopy($file);
            $data = $this->includeKey($file);
        }

        return $data;
    }

    /**
     * Read the key a key file returns
     *
     * A file that lost its opening tag would print the key into the page; what
     * a file prints is discarded.
     *
     * @param string $file the key file
     *
     * @return string|false the key, or false if the file gives no key
     */
    private function includeKey(string $file)
    {
        clearstatcache(true, $file);
        if (!$this->isFileOnDisk($file)) {
            return false;
        }
        $level = ob_get_level();
        ob_start();
        try {
            $data = include $file; // NOSONAR include_once would give true, not the key, on a second fetch
        } catch (\Error) {
            // ParseError included: a file cut off inside the key does not parse, and
            // one damaged so that it names a constant or function that does not exist
            // throws as it runs. A warning that a host's error handler turns into an
            // exception is not caught, as before.
            return false;
        } finally {
            // A buffer the file opened that cannot be removed stops the loop.
            while (ob_get_level() > $level && ob_end_clean()) {
                // discarded
            }
        }

        return (is_string($data) && '' !== $data) ? $data : false;
    }

    /**
     * Check if key data exists
     *
     * @param string|int $name key name
     *
     * @return boolean true if key exists, otherwise false
     */
    public function exists($name)
    {
        return file_exists($this->fileName($name));
    }

    /**
     * Windows directory links need rmdir() even when dangling. Junctions
     * have mode zero like other reparse points. Confirm that the final
     * component redirects before allowing rmdir() near a directory.
     */
    private function isWindowsLink(string $file): bool
    {
        clearstatcache(true, $file);
        if (function_exists('is_link') && is_link($file)) {
            return true;
        }
        $entry = function_exists('lstat') ? $this->quietly(static fn () => lstat($file)) : false;
        if (!is_array($entry) || 0 !== $entry['mode'] || !function_exists('realpath')) {
            return false;
        }
        $parent = realpath(dirname($file));
        if (false === $parent) {
            return false;
        }
        try {
            $target = (new \SplFileInfo($file))->getLinkTarget();
        } catch (\RuntimeException) {
            return false;
        }

        return 0 !== strcasecmp(str_replace('/', '\\', $target), rtrim($parent, '\\') . '\\' . basename($file));
    }

    /**
     * Detach a Windows directory link before removing it. Never pass the
     * reusable key name to rmdir(): another writer may have taken it.
     * Recheck after the move in case a directory took its place earlier.
     */
    private function removeWindowsLink(string $file): bool
    {
        if (!function_exists('rmdir') || !$this->isWindowsLink($file)) {
            return false;
        }
        $detached = dirname($file) . '/' . bin2hex(random_bytes(16)) . '-key.link';
        if (!$this->rename($file, $detached)) {
            return false;
        }
        if ($this->isWindowsLink($detached) && $this->quietly(static fn (): bool => rmdir($detached))) {
            return true;
        }
        // Restore a swapped-in directory or a link we could not remove.
        if ($this->isTaken($file) || !$this->rename($detached, $file)) {
            trigger_error('Failed to restore the key entry from ' . basename($detached), E_USER_WARNING);
        }

        return false;
    }

    /**
     * Delete a key
     *
     * A key that is not there gives false without a warning; one that PHP can
     * see but cannot remove gives false and an E_USER_WARNING that names the
     * key, not the path (in a folder PHP may not search, the key is not seen
     * and the call gives false alone). A symbolic link
     * in the key file's place is removed, also one that points to no file,
     * which would otherwise stand in the way of the next key; the file it
     * points to is left as it was. A copy of the file that OPcache holds is
     * dropped as well: with opcache.enable_file_override, exists() would find
     * it and report the deleted key as still there. It is dropped before the
     * file goes, while OPcache can still resolve its path, and again after, in
     * case another request read the file in between.
     *
     * @param string|int $name key name
     *
     * @return boolean true if key deleted, otherwise false
     */
    public function delete($name)
    {
        $file = $this->fileName($name);
        // Also for a key file that is gone: OPcache can still hold a copy of it.
        $this->dropCachedCopy($file);
        if (!$this->isTaken($file)) {
            return false;
        }
        try {
            $deleted = function_exists('unlink') && $this->quietly(static fn (): bool => unlink($file));
            if (!$deleted && '\\' === DIRECTORY_SEPARATOR) {
                $deleted = $this->removeWindowsLink($file);
            }
            if (!$deleted && $this->isTaken($file)) {
                // unlink()'s own warning, suppressed above, names the full path
                trigger_error('Failed to delete the key file for: ' . $name, E_USER_WARNING);
            }

            return $deleted;
        } finally {
            $this->dropCachedCopy($file);
        }
    }
}
