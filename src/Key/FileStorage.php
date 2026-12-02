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
     * that ignores case, names that differ only in case are the same file.
     *
     * @param string|int $name key name; any other type is refused
     *
     * @return string file name
     *
     * @throws \InvalidArgumentException on a name with any other character, or an empty one
     */
    protected function fileName($name)
    {
        // \z, not $: a trailing line feed must not pass.
        if ((!is_string($name) && !is_int($name)) || 1 !== preg_match('/^[A-Za-z0-9_.-]+\z/', (string) $name)) {
            throw new \InvalidArgumentException('Invalid key name');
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
     * A new key is written under another name and then moved into place, so a
     * reader never finds part of a key file. A key file that is already there,
     * or a symbolic link in its place, is written in place as before: it keeps
     * its owner, group and access mode, a read-only file is not replaced, and a
     * link is followed. A write in place that fails can leave a damaged file,
     * which fetch() then refuses.
     *
     * @param string $name key name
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
        if ($this->isTaken($file)) {
            $stored = $this->writeInPlace($file, $data);
        } else {
            $temp = $this->writeTemporary($file, $data);
            try {
                $stored = null !== $temp && $this->publish($temp, $file);
                if (!$stored && null !== $temp && $this->isTaken($file)) {
                    // Another request made the file meanwhile: write it as before, so its
                    // access mode decides, as for any key file that is there.
                    $stored = $this->writeInPlace($file, $data);
                }
            } finally {
                $this->discard($temp);
            }
        }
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
     * is dropped, so a key that is already in use is never replaced. This
     * relies on hard links. Where there are none (the file system has none, or
     * PHP's link() is disabled), or a symbolic link stands in the key file's
     * place, a later creator can still replace the key, as save() does.
     *
     * @param string $name key name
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
        if (is_link($file)) {
            // A link an administrator set up is written through, as save() does.
            if (file_exists($file)) {
                return false;
            }
            $stored = $this->writeInPlace($file, $data);
        } else {
            $temp = $this->writeTemporary($file, $data);
            try {
                $stored = null !== $temp && $this->publish($temp, $file);
            } finally {
                $this->discard($temp);
            }
            clearstatcache(true, $file);
        }
        if ($stored) {
            $this->dropCachedCopy($file);
        }
        if (!$stored && !file_exists($file)) {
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
     * called through its save(), as Basic::create() calls it. With a symbolic
     * link in the key file's place, a key stored meanwhile can still be
     * replaced, as with saveIfAbsent().
     *
     * Requests that check a key in different ways each keep only a key their
     * own check accepts. $isIntact runs while the lock is held, so it must
     * not call replaceIfDamaged() itself: for the same key it would wait for
     * its own lock, and for another key it could wait for a request that in
     * turn waits for this one.
     *
     * The damaged key is replaced through save(), which writes a key file that
     * is there in place: it keeps its owner, group and access mode, and a
     * read-only file is not replaced. A reader that finds the file half
     * written refuses it, as it refuses any damaged file, and its own
     * replacement waits for the lock.
     *
     * The lock is a file beside the key file, named like it with ".lock" in
     * place of ".php". It stays there for the next replacement, holds nothing,
     * and may be removed while no request is replacing the key. Where the lock
     * cannot be taken (the lock file cannot be made, or the file system has no
     * locks), the key is checked and replaced without it, and two requests can
     * then both replace the key, the later one winning. Only this method takes
     * the lock: a key replaced with save() or removed with delete() while it
     * runs can still be replaced.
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
     * @param string        $name     key name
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
        $lock = $this->lock($file);
        try {
            // Looked at before the key is read: Basic::create() can store a key at any
            // moment, and a key read as missing must not be replaced once it is there.
            if (!$this->isTaken($file)) {
                return $this->storeIfAbsent($name, $data);
            }
            $intact = static fn ($key): bool => is_string($key) && '' !== $key
                && (null === $isIntact || true === $isIntact($key));
            // The key as it is on disk now, not as a cached copy saw it before another
            // request replaced it. A missing file gives a warning that carries its path.
            $this->dropCachedCopy($file);
            if ($intact($this->quietly(fn () => $this->fetch($name)))) {
                return false;
            }
            // The copy may have stayed: the file itself decides. Only a key in the form
            // save() writes is read this way, so this can keep a key, never replace one,
            // and only while fetch() reads the file as this class does: the file of a
            // storage that decodes or checks keys in its own fetch() is not its key.
            if ($this->ownMethod('fetch') && $intact($this->writtenKey($file))) {
                return false;
            }
            if (!$this->isFile($file)) {
                // Deleted since it was looked at, or a link to no file.
                return $this->storeIfAbsent($name, $data);
            }

            return $this->save($name, $data);
        } finally {
            $this->unlock($lock);
        }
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
     * @param string $name key name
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

        return file_exists($file);
    }

    /**
     * Take the lock that guards the replacement of a key, waiting for it
     *
     * @param string $file the key file
     *
     * @return resource|null the open lock file, or null if the lock cannot be taken
     */
    private function lock(string $file)
    {
        $lockFile = substr($file, 0, -strlen('.php')) . '.lock';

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
     * @param resource|null $lock the open lock file
     *
     * @return void
     */
    private function unlock($lock): void
    {
        if (null !== $lock) {
            $this->quietly(static function () use ($lock): void {
                flock($lock, LOCK_UN);
                fclose($lock);
            });
        }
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
     * Write a key file in place, as save() always did
     *
     * @param string $file the key file, or a symbolic link to it
     * @param string $data key data
     *
     * @return bool true if the whole file was written
     */
    private function writeInPlace(string $file, string $data): bool
    {
        $contents = $this->contents($data);

        return strlen($contents) === $this->quietly(static fn () => file_put_contents($file, $contents));
    }

    /**
     * Run file calls without letting their PHP warnings out
     *
     * PHP's warnings of the file functions carry the full path, and an error
     * handler that throws even for a suppressed warning would end the request
     * with one. The callers report a failure by their return value instead.
     *
     * @template T
     *
     * @param callable(): T $call the file calls
     *
     * @return T what the calls returned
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
     * @param string $temp the temporary file
     * @param string $file the key file
     *
     * @return bool true if the temporary file now holds the key file's name
     */
    private function publish(string $temp, string $file): bool
    {
        // A name another request took is an outcome here, not a fault.
        return $this->quietly(function () use ($temp, $file): bool {
            // link() refuses a name that is taken, where rename() would replace the file.
            // A function named in disable_functions does not exist, and calling it throws.
            if (function_exists('link') && link($temp, $file)) {
                return true;
            }

            // Without hard links: move the file into place, unless the name was taken meanwhile.
            return !$this->isTaken($file) && rename($temp, $file);
        });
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
        // Another request can have made the file since PHP last looked.
        clearstatcache(true, $file);

        return file_exists($file) || is_link($file);
    }

    /**
     * Write the contents of a key file under a temporary name beside it
     *
     * The file is created as a key file always was, with the access mode the
     * process gives new files. Its name ends in ".php" as the key file's does: a
     * web server that serves this directory runs such a file and shows nothing,
     * where it would send a file of another type as text.
     *
     * @param string $file the key file
     * @param string $data key data
     *
     * @return string|null the temporary file, or null if it could not be written in full
     */
    private function writeTemporary(string $file, string $data): ?string
    {
        $contents = $this->contents($data);
        // Short and of one length, whatever the key name: no key file is named like this.
        $temp = dirname($file) . '/' . bin2hex(random_bytes(8)) . '-key.tmp.php';

        $created = false;
        $complete = false;
        try {
            $complete = $this->quietly(static function () use ($temp, $contents, &$created): bool {
                $handle = fopen($temp, 'x');
                if (false === $handle) {
                    return false;
                }
                $created = true;
                try {
                    $written = fwrite($handle, $contents);

                    // fclose() reports no failure of its own; fsync() makes a file system that
                    // holds back a write error (a full disk, a quota) report it here.
                    return strlen($contents) === $written && (!function_exists('fsync') || fsync($handle));
                } finally {
                    fclose($handle);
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
     * Remove a temporary file, if it is (still) there
     *
     * @param string|null $temp the temporary file
     *
     * @return void
     */
    private function discard(?string $temp): void
    {
        if (null !== $temp && is_file($temp) && !$this->quietly(static fn () => unlink($temp))) {
            // A copy of the key stays beside the key file. It is a .php file, which a web
            // server runs and shows nothing for, but an administrator should remove it.
            trigger_error('Failed to remove the temporary key file ' . basename($temp), E_USER_WARNING);
        }
    }

    /**
     * Fetch key data by name
     *
     * A key file holds a string that is not empty. A file that gives anything
     * else is no key: an empty file, which an interrupted write can leave
     * behind, is included as int 1, and that must not be read as the key "1". A
     * file cut off inside the key does not parse, and a file whose code throws
     * an Error as it runs gives no key either. When such a read came from a
     * copy that OPcache holds, the copy is dropped and the file read once more,
     * since the file itself can have been repaired meanwhile.
     *
     * @param string $name key name
     *
     * @return string|false key data (possibly serialized) or false on error
     *
     * @throws \InvalidArgumentException on an unusable key name
     */
    public function fetch($name)
    {
        $file = $this->fileName($name);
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
     * @param string $name key name
     *
     * @return boolean true if key exists, otherwise false
     */
    public function exists($name)
    {
        return file_exists($this->fileName($name));
    }

    /**
     * Delete a key
     *
     * A copy of the file that OPcache holds is dropped as well: with
     * opcache.enable_file_override, exists() would find it and report the
     * deleted key as still there. It is dropped before the file goes, while
     * OPcache can still resolve its path, and again after, in case another
     * request read the file in between.
     *
     * @param string $name key name
     *
     * @return boolean true if key deleted, otherwise false
     */
    public function delete($name)
    {
        $file = $this->fileName($name);
        $this->dropCachedCopy($file);
        try {
            return unlink($file);
        } finally {
            $this->dropCachedCopy($file);
        }
    }
}
