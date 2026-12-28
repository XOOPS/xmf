<?php

declare(strict_types=1);

namespace Xmf\Presentation;

use Xmf\Pagination\PaginatedResult;

/**
 * CSS-agnostic, HTML-free table view-model for module and theme renderers.
 */
final class DataTable
{
    /** @var list<Column> */
    private array $columns = [];

    /** @var list<Action> */
    private array $actions = [];

    /** @var list<array<string, mixed>> */
    private array $rows = [];

    /** @var array{total: int, page: int, perPage: int, totalPages: int, hasNext: bool, hasPrevious: bool}|null */
    private ?array $pagination = null;

    private string $baseUrl = '';
    private string $emptyMessage = '';
    private ?string $sortColumn = null;
    private string $sortDirection = 'ASC';

    public function __construct(private readonly string $idField = 'id')
    {
    }

    public static function create(string $idField = 'id'): self
    {
        return new self($idField);
    }

    /** @param list<Column> $columns */
    public function columns(array $columns): self
    {
        $this->columns = $columns;

        return $this;
    }

    public function addColumn(Column $column): self
    {
        $this->columns[] = $column;

        return $this;
    }

    /** @return list<Column> */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /** @param list<Action> $actions */
    public function actions(array $actions): self
    {
        $this->actions = $actions;

        return $this;
    }

    public function addAction(Action $action): self
    {
        $this->actions[] = $action;

        return $this;
    }

    /** @return list<Action> */
    public function getActions(): array
    {
        return $this->actions;
    }

    public function isEmpty(): bool
    {
        return [] === $this->rows;
    }

    /** @param list<array<string, mixed>> $rows */
    public function setData(array $rows): self
    {
        $this->rows = $rows;

        return $this;
    }

    /** @param PaginatedResult<array<string, mixed>|object> $result */
    public function data(PaginatedResult $result): self
    {
        $this->rows = array_map(self::normaliseRow(...), $result->items());
        $this->pagination = [
            'total' => $result->total,
            'page' => $result->page,
            'perPage' => $result->perPage,
            'totalPages' => $result->totalPages(),
            'hasNext' => $result->hasNextPage(),
            'hasPrevious' => $result->hasPreviousPage(),
        ];

        return $this;
    }

    public function baseUrl(string $baseUrl): self
    {
        $this->baseUrl = $baseUrl;

        return $this;
    }

    public function sort(string $column, string $direction = 'ASC'): self
    {
        $allowed = [$this->idField]; // the usual order of a list, also without a column of its own
        foreach ($this->columns as $definition) {
            if ($definition->sortable) {
                $allowed[] = $definition->sortField;
            }
        }
        if (!in_array($column, $allowed, true)) {
            throw new \InvalidArgumentException(sprintf('Sort field "%s" is not an allowed sortable column.', $column));
        }
        $this->sortColumn = $column;
        $this->sortDirection = 'DESC' === strtoupper($direction) ? 'DESC' : 'ASC';

        return $this;
    }

    public function setEmptyMessage(string $message): self
    {
        $this->emptyMessage = $message;

        return $this;
    }

    /** @return list<array{id: mixed, cells: array<string, array{type: string, text: string, url: string|null, variant: string|null}>, actions: list<array{name: string, label: string, url: string, variant: string, icon: string, confirm: string|null}>}> */
    public function getFormattedRows(): array
    {
        $formatted = [];
        foreach ($this->rows as $row) {
            $cells = [];
            foreach ($this->columns as $column) {
                $cells[$column->key] = $column->format($row[$column->key] ?? null, $row)->toArray();
            }

            // {id} of an action is the id of the row, also when another column is called "id".
            $actionRow = array_key_exists($this->idField, $row) ? ['id' => $row[$this->idField]] + $row : $row + ['id' => null];
            $actions = [];
            foreach ($this->actions as $action) {
                if ($action->isVisible($actionRow)) {
                    $actions[] = $action->toArray($actionRow);
                }
            }
            $formatted[] = ['id' => $row[$this->idField] ?? null, 'cells' => $cells, 'actions' => $actions];
        }

        return $formatted;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'idField' => $this->idField,
            'columns' => array_map($this->columnView(...), $this->columns),
            'rows' => $this->getFormattedRows(),
            'hasActions' => [] !== $this->actions,
            'baseUrl' => $this->baseUrl,
            'sort' => ['column' => $this->sortColumn, 'direction' => $this->sortDirection],
            'pagination' => $this->pagination,
            'emptyMessage' => $this->emptyMessage,
            'isEmpty' => $this->isEmpty(),
        ];
    }

    /** @return array<string, mixed> */
    private function columnView(Column $column): array
    {
        $view = $column->toArray();
        $active = $column->sortable && $column->sortField === $this->sortColumn;
        $nextDirection = $active && 'ASC' === $this->sortDirection ? 'DESC' : 'ASC';
        $sortUrl = null;
        if ($column->sortable && '' !== $this->baseUrl) {
            $separator = str_contains($this->baseUrl, '?') ? '&' : '?';
            $sortUrl = $this->baseUrl . $separator . http_build_query([
                'sort' => $column->sortField,
                'order' => strtolower($nextDirection),
            ], '', '&', PHP_QUERY_RFC3986);
        }

        return $view + [
            'active' => $active,
            'direction' => $active ? $this->sortDirection : null,
            'nextDirection' => $nextDirection,
            'sortUrl' => $sortUrl,
        ];
    }

    /**
     * @param array<string, mixed>|object $row
     * @return array<string, mixed>
     */
    private static function normaliseRow(array|object $row): array
    {
        if (is_array($row)) {
            return $row;
        }
        if (method_exists($row, 'toArray')) {
            $values = $row->toArray();
            if (is_array($values)) {
                return $values;
            }
        }
        if (method_exists($row, 'getValues')) {
            $values = $row->getValues();
            if (is_array($values)) {
                return $values;
            }
        }

        return get_object_vars($row);
    }
}
