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
     * The key file is written under another name and then moved into place, so
     * a reader finds the previous key or the new one, never part of a file. A
     * write that fails (a full disk, a directory that cannot be written)
     * leaves the previous key as it was.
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
        $file = $this->storedAt($this->fileName($name));
        // Moving a file into place needs no right to write the file it replaces, so
        // a key file that was made read-only is refused here, as a plain write was.
        $replaces = is_file($file);
        // The new file takes the access mode an administrator gave the old one.
        $mode = $replaces ? @fileperms($file) : false;
        $mode = (false === $mode) ? 0666 & ~umask() : $mode & 0777;
        $temp = (!$replaces || is_writable($file)) ? $this->writeTemporary($file, $data, $mode) : null;
        // The PHP warnings of the file functions would carry the full path.
        if (null !== $temp && @rename($temp, $file)) {
            return true;
        }
        $this->discard($temp);
        trigger_error('Failed to write the key file for: ' . $name, E_USER_WARNING);

        return false;
    }

    /**
     * Save key data by name, unless a key of that name is already stored
     *
     * Several requests can find no key at the same moment and each bring one.
     * The first to finish stores its key; the others get false and their key
     * is dropped, so a key that is already in use is never replaced. This
     * relies on hard links; where there are none (the file system has none, or
     * PHP's link() is disabled) a later creator can still replace the key, as
     * save() does.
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
        $file = $this->storedAt($this->fileName($name));
        if (file_exists($file)) {
            return false;
        }
        $temp = $this->writeTemporary($file, $data, 0666 & ~umask());
        // link() refuses a name that is taken, where rename() would replace the file.
        // A function named in disable_functions does not exist, and calling it throws.
        $stored = null !== $temp && function_exists('link') && @link($temp, $file);
        clearstatcache(true, $file);
        if (!$stored && null !== $temp && !file_exists($file)) {
            $stored = @rename($temp, $file);
            clearstatcache(true, $file);
        }
        $this->discard($temp);
        if (!$stored && !file_exists($file)) {
            trigger_error('Failed to write the key file for: ' . $name, E_USER_WARNING);
        }

        return $stored;
    }

    /**
     * The file a key is kept in: the key file, or the file it links to
     *
     * A key shared through a symbolic link is written where the link points,
     * and the link stays, as with a plain write.
     *
     * @param string $file the key file
     *
     * @return string the file to write
     */
    private function storedAt(string $file): string
    {
        if (!is_link($file)) {
            return $file;
        }
        $target = realpath($file);
        if (false === $target) {
            // realpath() resolves only what exists, and this target is not there yet.
            $target = (string) readlink($file);
            if (1 !== preg_match('#^(?:[/\\\\]|[A-Za-z]:)#', $target)) {
                $target = dirname($file) . '/' . $target;
            }
        }

        return $target;
    }

    /**
     * Write the contents of a key file under a temporary name beside it
     *
     * The temporary name ends in ".php" as the key file does: a web server
     * that serves this directory runs such a file and shows nothing, where it
     * would send a file of another type as text.
     *
     * @param string $file the key file
     * @param string $data key data
     * @param int    $mode access mode the file gets once it is complete
     *
     * @return string|null the temporary file, or null if it could not be written in full
     */
    private function writeTemporary(string $file, string $data, int $mode): ?string
    {
        $contents = "<?php\n//**Warning** modifying this file will break things!\n"
                    . 'return ' . var_export($data, true) . ";\n";
        // Short and of one length, whatever the key name: no key file is named like this.
        $temp = dirname($file) . '/' . bin2hex(random_bytes(8)) . '-key.tmp.php';
        // The PHP warnings of the file functions would carry the full path.
        $handle = @fopen($temp, 'x');
        if (false === $handle) {
            return null;
        }
        // Readable by its owner only while the key is written, whatever mode it ends with.
        @chmod($temp, 0600);
        $written = @fwrite($handle, $contents);
        fclose($handle);
        if (strlen($contents) === $written) {
            @chmod($temp, $mode);

            return $temp;
        }
        $this->discard($temp);

        return null;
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
        if (null !== $temp && is_file($temp)) {
            @unlink($temp);
        }
    }

    /**
     * Fetch key data by name
     *
     * A key file holds a string that is not empty. A file that gives anything
     * else is no key: an empty file, which an interrupted write could leave
     * behind before save() wrote in one step, is included as int 1, and that
     * must not be read as the key "1". A file cut off inside the key does not
     * parse.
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
        try {
            $data = include $file;
        } catch (\ParseError $e) {
            return false;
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
     * @param string $name key name
     *
     * @return boolean true if key deleted, otherwise false
     */
    public function delete($name)
    {
        return unlink($this->fileName($name));
    }
}
