<?php

declare(strict_types=1);

// Small stand-ins for the parts of the XOOPS core that Page, Visitor and Submission use.

final class XmfPageTpl
{
    /** @var array<string, mixed> */
    public array $values = [];

    /** @param array<string, mixed> $values */
    public function assign(array $values): void
    {
        $this->values = $values + $this->values;
    }
}

final class xos_opal_Theme
{
    /** @var list<array{string, array<string, string>}> */
    public array $files = [];

    public function addStylesheet(string $file): void
    {
        $this->files[] = [$file, []];
    }

    /** @param array<string, string> $attributes */
    public function addScript(string $file, array $attributes): void
    {
        $this->files[] = [$file, $attributes];
    }
}

final class XmfPageSecurity
{
    public function __construct(private readonly bool $valid)
    {
    }

    public function check(): bool
    {
        return $this->valid;
    }

    /** @return list<string> */
    public function getErrors(): array
    {
        return ['No valid token'];
    }
}

final class XmfPageRights
{
    /** @var list<string> right|item|group|module */
    public static array $rights = [];

    /** @param list<int> $groups */
    public function checkRight(string $right, int $item, array $groups, int $module): bool
    {
        foreach ($groups as $group) {
            if (in_array("$right|$item|$group|$module", self::$rights, true)) {
                return true;
            }
        }

        return false;
    }

    public function getByDirname(string $dirname): false
    {
        return false;
    }
}

class XoopsModule
{
    public function __construct(private readonly int $mid)
    {
    }

    public function getVar(string $name, string $format): int
    {
        return $this->mid;
    }
}

class XoopsUser
{
    /**
     * @param array<int|string> $groups
     * @param list<int>         $administers
     */
    public function __construct(private readonly int $uid, private readonly string $uname, private readonly array $groups, private readonly array $administers)
    {
    }

    public function getVar(string $name, string $format): int|string
    {
        return $name === 'uid' ? $this->uid : $this->uname;
    }

    /** @return array<int|string> */
    public function getGroups(): array
    {
        return $this->groups;
    }

    public function isAdmin(int $module): bool
    {
        return in_array($module, $this->administers, true);
    }
}

function xoops_getHandler(string $name): XmfPageRights
{
    return new XmfPageRights();
}

function redirect_header(string $url, int $seconds, string $message): never
{
    throw new RuntimeException("$url|$seconds|$message");
}
