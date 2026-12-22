<?php

declare(strict_types=1);

namespace Xmf\Pagination;

/**
 * Immutable page data and metadata, with optional lazy item loading.
 *
 * @template T
 */
final class PaginatedResult implements \JsonSerializable
{
    /** @var list<T>|null */
    private ?array $resolvedItems = null;

    /** @var \Closure(): list<T> */
    private readonly \Closure $itemSource;

    private function __construct(
        \Closure $itemSource,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
    ) {
        $this->itemSource = $itemSource;
    }

    /**
     * @template U
     * @param list<U> $items
     * @return self<U>
     */
    public static function fromArray(array $items, int $total, int $page, int $perPage): self
    {
        return new self(
            static fn(): array => $items,
            max(0, $total),
            max(1, $page),
            max(1, $perPage),
        );
    }

    /**
     * @template U
     * @param callable(): list<U> $itemSource
     * @return self<U>
     */
    public static function lazy(callable $itemSource, int $total, int $page, int $perPage): self
    {
        return new self(
            $itemSource(...),
            max(0, $total),
            max(1, $page),
            max(1, $perPage),
        );
    }

    /** @return self<never> */
    public static function empty(int $perPage = 10): self
    {
        return self::fromArray([], 0, 1, $perPage);
    }

    /** @return list<T> */
    public function items(): array
    {
        if (null === $this->resolvedItems) {
            $items = ($this->itemSource)();
            if (!array_is_list($items)) {
                $items = array_values($items);
            }
            $this->resolvedItems = $items;
        }

        return $this->resolvedItems;
    }

    public function totalPages(): int
    {
        return (int) ceil($this->total / $this->perPage);
    }

    public function hasNextPage(): bool
    {
        return $this->page < $this->totalPages();
    }

    public function hasPreviousPage(): bool
    {
        return $this->page > 1;
    }

    public function nextPage(): int
    {
        return min($this->page + 1, max(1, $this->totalPages()));
    }

    public function previousPage(): int
    {
        return max(1, $this->page - 1);
    }

    public function offset(): int
    {
        // The page often comes from the URL: a huge number must not overflow to a float.
        return $this->page - 1 > intdiv(PHP_INT_MAX, $this->perPage)
            ? PHP_INT_MAX
            : ($this->page - 1) * $this->perPage;
    }

    public function count(): int
    {
        return count($this->items());
    }

    public function isEmpty(): bool
    {
        return 0 === $this->total;
    }

    /**
     * @template U
     * @param callable(T): U $callback
     * @return self<U>
     */
    public function map(callable $callback): self
    {
        return self::fromArray(
            array_map($callback, $this->items()),
            $this->total,
            $this->page,
            $this->perPage,
        );
    }

    /** @return array{items: list<T>, total: int, page: int, perPage: int, totalPages: int} */
    public function toArray(): array
    {
        return [
            'items' => $this->items(),
            'total' => $this->total,
            'page' => $this->page,
            'perPage' => $this->perPage,
            'totalPages' => $this->totalPages(),
        ];
    }

    /** @return array{items: list<T>, total: int, page: int, perPage: int, totalPages: int} */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
