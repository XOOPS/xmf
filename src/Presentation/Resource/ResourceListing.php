<?php

declare(strict_types=1);

namespace Xmf\Presentation\Resource;

use Xmf\Enum\DataType;
use Xmf\Enum\SortOrder;
use Xmf\Pagination\PaginatedResult;
use Xmf\Presentation\Action;
use Xmf\Presentation\BulkAction;
use Xmf\Presentation\BulkActionResult;
use Xmf\Presentation\Column;
use Xmf\Presentation\DataTable;
use Xmf\Presentation\TableStateManager;
use Xmf\Reflection\FieldDefinitionReader;

/**
 * PROTOTYPE — schema-driven admin "Resource" listing.
 *
 * @experimental Not covered by the BC promise. This is the Phase-2 façade
 *   prototype: it demonstrates the *declare, don't draw* pattern on the
 *   consolidated, CSS-agnostic {@see DataTable}. Its shape will be reconciled
 *   with XMF's authoring API (`AdminPage`) before it stabilises;
 *   consumers should treat it as illustrative, and may always build a
 *   {@see DataTable} directly.
 *
 * A module declares a *resource* — a handler plus a blank prototype entity —
 * and gets a complete, framework-neutral list view-model:
 *
 *   $view = (new ResourceListing($articleHandler, new Article()))
 *       ->hide('body', 'meta_description')
 *       ->actions([Action::edit('a.php?op=edit&id={id}'), Action::delete('a.php?op=del&id={id}')])
 *       ->view();
 *   $xoopsTpl->assign('table', $view);   // any conformant admin theme renders it
 *
 * Columns are auto-derived from the entity's own `XoopsObject` vars via
 * {@see FieldDefinitionReader} (the retrofit path — no new declaration needed
 * for existing modules), or overridden explicitly with {@see self::columns()}.
 * The output carries semantic intent only (no Bootstrap/Tailwind classes, no
 * rendered HTML) — the active theme owns the markup.
 */
final class ResourceListing
{
    /** @var list<Column>|null */
    private ?array $columns = null;

    /** @var list<Action> */
    private array $actions = [];

    /** @var list<string> */
    private array $hidden = [];

    /** @var array<string, array<string, string>> field => option label map ([] = free equals filter) */
    private array $filterable = [];

    /** @var list<string> */
    private array $searchable = [];

    /** @var list<BulkAction> */
    private array $bulkActions = [];

    /** Request keys the bulk form posts under. */
    private const BULK_ACTION_KEY = 'bulk_action';
    private const BULK_IDS_KEY    = 'selected';

    public function __construct(
        private readonly \XoopsPersistableObjectHandler $handler,
        private readonly \XoopsObject $prototype,
        private readonly string $idField = 'id',
    ) {
    }

    /** Explicit columns override the auto-derived set. @param list<Column> $columns */
    public function columns(array $columns): self
    {
        $this->columns = $columns;

        return $this;
    }

    /** @param list<Action> $actions */
    public function actions(array $actions): self
    {
        $this->actions = $actions;

        return $this;
    }

    /** Fields to omit from the auto-derived columns (ids, large text, internal flags). */
    public function hide(string ...$fields): self
    {
        $this->hidden = array_merge($this->hidden, $fields);

        return $this;
    }

    /**
     * Declare a filterable column. With an options map it becomes a select
     * filter whose value must be one of the declared keys (whitelist); with no
     * options it is a free equals-filter. Only declared fields are ever applied
     * to the query — arbitrary request filters are ignored.
     *
     * @param array<string, string> $options value => label
     */
    public function filterable(string $field, array $options = []): self
    {
        $this->filterable[$field] = $options;

        return $this;
    }

    /** Declare the columns a keyword search (`filters[q]`) matches with LIKE. */
    public function searchable(string ...$fields): self
    {
        $this->searchable = array_merge($this->searchable, $fields);

        return $this;
    }

    /**
     * Declare table-wide actions applied to the selected rows. Only declared
     * actions can ever run (whitelist); {@see self::executeBulk()} dispatches
     * the matching one over the sanitised selection.
     */
    public function bulkActions(BulkAction ...$actions): self
    {
        $this->bulkActions = array_merge($this->bulkActions, $actions);

        return $this;
    }

    /**
     * Build the CSS-agnostic list view-model. State (sort/page) comes from the
     * request unless one is supplied.
     *
     * @return array<string, mixed>
     */
    public function view(?TableStateManager $state = null): array
    {
        $state ??= new TableStateManager($this->idField, SortOrder::Asc, 1, 20, []);

        $columns  = $this->columns ?? $this->autoColumns();
        $sortable = array_map(
            static fn(Column $column): string => $column->sortField,
            array_filter($columns, static fn(Column $column): bool => $column->sortable),
        );
        // The sort field can come from the address: only a sortable column or the id reaches the query.
        $isSortable = in_array($state->sortField, $sortable, true);
        if (!$isSortable && $state->sortField !== $this->idField) {
            $state = new TableStateManager($this->idField, $state->sortOrder, $state->currentPage, $state->perPage, $state->filters);
        }

        $criteria = $state->toCriteria();               // sort / limit / offset
        $this->applyFiltersTo($criteria, $state->filters);

        $table = DataTable::create($this->idField)
            ->columns($columns)
            ->actions($this->actions);
        if ($isSortable) {
            $table->sort($state->sortField, $state->sortOrder->value);
        }

        // Current page of rows, plus the WHERE-aware total (getCount ignores
        // limit/start) so the theme can render real pagination controls.
        $rows = array_map(
            static fn(\XoopsObject $o): array => $o->getValues(),
            $this->handler->getObjects($criteria),
        );
        $total = $this->handler->getCount($criteria);
        $table->data(PaginatedResult::fromArray($rows, $total, $state->currentPage, $state->perPage));

        $view = $table->toArray();
        $view['filters'] = $this->filterControls($state->filters);
        $view['bulk'] = $this->bulkControls();

        return $view;
    }

    /**
     * View-model for the theme's bulk-action bar: the declared actions plus the
     * request keys and a CSRF token. When enabled, the theme renders a
     * per-row checkbox (value = the row's `id`) and posts the chosen action.
     *
     * @return array<string, mixed>
     */
    private function bulkControls(): array
    {
        if ($this->bulkActions === []) {
            return ['enabled' => false, 'actions' => []];
        }

        return [
            'enabled'     => true,
            'actions'     => array_map(static fn(BulkAction $a): array => $a->toArray(), $this->bulkActions),
            'actionField' => self::BULK_ACTION_KEY,
            'idsField'    => self::BULK_IDS_KEY,
            'csrf'        => $this->csrf(),
        ];
    }

    /**
     * Execute a submitted bulk action safely. Whitelists the requested action
     * name against the declared set, sanitises the selection to positive ints,
     * and runs the matching action's callback. Returns a {@see BulkActionResult}
     * describing what ran (`none()` if nothing did).
     *
     * The caller MUST verify CSRF before calling this — mirroring the write
     * path (the token is emitted in `view()['bulk']['csrf']`):
     *
     *   if ($GLOBALS['xoopsSecurity']->check()) {
     *       $result = $listing->executeBulk(\Xmf\Request::gets());
     *       if ($result->ran()) { redirect_header('x.php', 2, $result->count . ' updated'); }
     *   }
     *
     * @param array<string, mixed> $request
     */
    public function executeBulk(array $request): BulkActionResult
    {
        $name = (string) (is_scalar($request[self::BULK_ACTION_KEY] ?? null) ? $request[self::BULK_ACTION_KEY] : '');
        $action = $this->matchBulkAction($name);
        if ($action === null) {
            return BulkActionResult::none();
        }

        $ids = $this->sanitiseIds($request[self::BULK_IDS_KEY] ?? []);
        if ($ids === []) {
            return BulkActionResult::none();
        }

        return new BulkActionResult($action->name, $action->run($ids), $ids);
    }

    private function matchBulkAction(string $name): ?BulkAction
    {
        if ($name === '') {
            return null;
        }
        foreach ($this->bulkActions as $action) {
            if ($action->name === $name) {
                return $action;
            }
        }

        return null;
    }

    /**
     * Coerce a submitted selection to a list of unique positive ints — the only
     * ids that can ever reach a callback.
     *
     * @return list<int>
     */
    private function sanitiseIds(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $value) {
            if (is_scalar($value) && (int) $value > 0) {
                $ids[(int) $value] = true;
            }
        }

        return array_keys($ids);
    }

    /** @return array{name: string, value: string}|null */
    private function csrf(): ?array
    {
        $security = $GLOBALS['xoopsSecurity'] ?? null;
        if (is_object($security) && method_exists($security, 'createToken')) {
            return ['name' => 'XOOPS_TOKEN_REQUEST', 'value' => (string) $security->createToken()];
        }

        return null;
    }

    /**
     * Add WHERE clauses for the *declared* filters only (whitelist) plus an
     * optional keyword search across the declared searchable columns.
     *
     * @param array<string, mixed> $active
     */
    private function applyFiltersTo(\CriteriaCompo $criteria, array $active): void
    {
        foreach ($this->filterable as $field => $options) {
            $value = $active[$field] ?? null;
            if ($value === null || $value === '' || !is_scalar($value)) {
                continue;
            }
            // A select filter's value must be one of the declared options.
            if ($options !== [] && !array_key_exists((string) $value, $options)) {
                continue;
            }
            $criteria->add(new \Criteria($field, (string) $value));
        }

        $query = trim((string) ($active['q'] ?? ''));
        if ($query !== '' && $this->searchable !== []) {
            $search = new \CriteriaCompo();
            foreach ($this->searchable as $field) {
                $search->add(new \Criteria($field, '%' . $this->escapeLike($query) . '%', 'LIKE'), 'OR');
            }
            $criteria->add($search);
        }
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * View-model for the theme's filter bar: declared controls with current
     * values, and the search state.
     *
     * @param array<string, mixed> $active
     * @return array<string, mixed>
     */
    private function filterControls(array $active): array
    {
        $controls = [];
        foreach ($this->filterable as $field => $options) {
            $controls[] = [
                'field'   => $field,
                'label'   => ucwords(str_replace('_', ' ', $field)),
                'options' => $options,
                'value'   => (string) (is_scalar($active[$field] ?? null) ? $active[$field] : ''),
            ];
        }

        return [
            'controls'   => $controls,
            'searchable' => $this->searchable !== [],
            'query'      => (string) (is_scalar($active['q'] ?? null) ? $active['q'] : ''),
        ];
    }

    /**
     * Derive columns from the prototype entity's declared vars (the retrofit
     * bridge for existing `XoopsObject`-based modules).
     *
     * @return list<Column>
     */
    private function autoColumns(): array
    {
        $columns = [];
        foreach ((new FieldDefinitionReader())->getFieldTypes($this->prototype) as $name => $legacyType) {
            if ($name === $this->idField || in_array($name, $this->hidden, true)) {
                continue;
            }
            $columns[] = $this->columnFor($name, DataType::tryFromLegacy($legacyType));
        }

        return $columns;
    }

    private function columnFor(string $name, ?DataType $type): Column
    {
        $label = ucwords(str_replace('_', ' ', $name));

        return match (true) {
            $type?->isTemporal() === true      => Column::datetime($name, $label)->sortable(),
            $type === DataType::Integer         => Column::number($name, $label)->sortable(),
            $type === DataType::TxtArea         => Column::truncate($name, $label),
            default                             => Column::text($name, $label)->sortable(),
        };
    }
}
