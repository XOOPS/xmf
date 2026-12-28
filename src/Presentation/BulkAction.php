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

namespace Xmf\Presentation;

/**
 * A table-wide action applied to the *selected* rows (Delete selected,
 * Publish selected, …).
 *
 * Unlike a row {@see Action} — which carries a per-row url — a bulk action is
 * posted to a single endpoint with the selected ids. It declares its semantic
 * presentation (variant, icon, confirm) for the theme, and holds an optional
 * server-side callback that {@see \Xmf\Presentation\Resource\ResourceListing::executeBulk()}
 * invokes with the whitelisted, sanitised id list. The callback is never
 * exposed in the view-model — CSS-agnostic by contract, no markup, no class.
 *
 * Usage:
 *   BulkAction::delete()->using(fn(array $ids) => $handler->deleteSelected($ids));
 *   BulkAction::custom('feature', 'Feature selected')
 *       ->variant(ActionVariant::Warning)->icon('star')->confirm('Feature these?')
 *       ->using(fn(array $ids) => $handler->feature($ids));
 */
final readonly class BulkAction
{
    /** @var callable(list<int>): (int|null)|null */
    private mixed $callback;

    /**
     * @param string        $name    Action identifier submitted as the chosen bulk action
     * @param string        $label   Display label
     * @param ActionVariant $variant Semantic intent (theme maps it to a class)
     * @param string        $icon    Semantic icon name (e.g. 'trash') — NOT 'fa-trash'
     * @param string|null   $confirm Confirmation message (null = no confirmation)
     * @param callable|null $callback Server-side handler: fn(list<int> $ids): int|null
     */
    public function __construct(
        public string $name,
        public string $label,
        public ActionVariant $variant = ActionVariant::Default,
        public string $icon = '',
        public ?string $confirm = null,
        ?callable $callback = null,
    ) {
        $this->callback = $callback;
    }

    // --- Factories (semantic; no framework classes) --------------------------

    public static function delete(): self
    {
        return new self('delete', 'Delete selected', ActionVariant::Danger, 'trash', 'Delete the selected items?');
    }

    public static function publish(): self
    {
        return new self('publish', 'Publish selected', ActionVariant::Success, 'check');
    }

    public static function archive(): self
    {
        return new self('archive', 'Archive selected', ActionVariant::Secondary, 'archive', 'Archive the selected items?');
    }

    public static function custom(string $name, string $label): self
    {
        return new self($name, $label);
    }

    // --- Fluent modifiers (immutable) ----------------------------------------

    public function variant(ActionVariant $variant): self
    {
        return new self($this->name, $this->label, $variant, $this->icon, $this->confirm, $this->callback);
    }

    public function icon(string $icon): self
    {
        return new self($this->name, $this->label, $this->variant, $icon, $this->confirm, $this->callback);
    }

    public function confirm(string $message): self
    {
        return new self($this->name, $this->label, $this->variant, $this->icon, $message, $this->callback);
    }

    /** @param callable(list<int>): (int|null) $callback */
    public function using(callable $callback): self
    {
        return new self($this->name, $this->label, $this->variant, $this->icon, $this->confirm, $callback);
    }

    // --- Runtime -------------------------------------------------------------

    public function hasCallback(): bool
    {
        return $this->callback !== null;
    }

    /**
     * Run the server-side handler over the selected ids. Returns the affected
     * count — the callback's return when it is an int, else the id count.
     *
     * @param list<int> $ids
     */
    public function run(array $ids): int
    {
        if ($this->callback === null) {
            return 0;
        }
        $affected = ($this->callback)($ids);

        return is_int($affected) ? $affected : count($ids);
    }

    /**
     * View-model for the theme's bulk-action control. Semantic intent only —
     * never a CSS class, never the callback.
     *
     * @return array{name: string, label: string, variant: string, icon: string, confirm: string|null}
     */
    public function toArray(): array
    {
        return [
            'name'    => $this->name,
            'label'   => $this->label,
            'variant' => $this->variant->value,
            'icon'    => $this->icon,
            'confirm' => $this->confirm,
        ];
    }
}
