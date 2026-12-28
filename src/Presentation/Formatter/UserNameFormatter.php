<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Presentation\Formatter;

use Xmf\Presentation\Cell;
use Xmf\Presentation\FormatterInterface;

/**
 * Resolves a user id to a display name via an injected lookup.
 *
 * Gives the name as text, or as a link to the page of the user when a link pattern is given.
 * The template escapes it.
 *
 * Usage:
 *   Column::custom('author_id', 'Author', new UserNameFormatter(
 *       userLookup: fn(int $id) => $userRepo->find($id)?->name ?? 'Unknown',
 *       linkPattern: 'userinfo.php?uid={id}',
 *   ))->sortable();
 */
final readonly class UserNameFormatter implements FormatterInterface
{
    /** @var callable(int): string */
    private mixed $userLookup;

    /**
     * @param callable(int): string $userLookup   Resolves user id → display name
     * @param string|null           $linkPattern  URL pattern with {id} placeholder
     * @param string                $unknownLabel Label for unknown/deleted users
     */
    public function __construct(
        callable $userLookup,
        private ?string $linkPattern = null,
        private string $unknownLabel = 'Unknown',
    ) {
        $this->userLookup = $userLookup;
    }

    /** @param array<string, mixed> $row */
    public function format(mixed $value, array $row = []): Cell
    {
        $userId = is_numeric($value) ? (int) $value : 0;
        $userName = 0 === $userId ? '' : ($this->userLookup)($userId);
        if ('' === $userName || $userName === $this->unknownLabel) {
            return Cell::text($this->unknownLabel);
        }

        return null === $this->linkPattern
            ? Cell::text($userName)
            : Cell::link($userName, str_replace('{id}', (string) $userId, $this->linkPattern));
    }

    /**
     * Build from a pre-loaded user cache (efficient for large tables).
     *
     * @param array<int, string> $userCache Map of user id → display name
     */
    public static function fromCache(array $userCache, ?string $linkPattern = null, string $unknownLabel = 'Unknown'): self
    {
        return new self(
            userLookup: static fn(int $id): string => $userCache[$id] ?? $unknownLabel,
            linkPattern: $linkPattern,
            unknownLabel: $unknownLabel,
        );
    }
}
