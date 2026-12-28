<?php

declare(strict_types=1);

namespace Xmf\Presentation;

/** HTML-free row action with URL-encoded row interpolation. */
final readonly class Action
{
    /** @var \Closure(array<string, mixed>): bool|null */
    private ?\Closure $condition;

    /** @param callable(array<string, mixed>): bool|null $condition */
    public function __construct(
        public string $name,
        public string $label,
        public string $urlPattern,
        public ActionVariant $variant = ActionVariant::Default,
        public string $icon = '',
        public ?string $confirm = null,
        ?callable $condition = null,
    ) {
        $this->condition = null === $condition ? null : $condition(...);
    }

    public static function custom(string $name, string $label, string $urlPattern): self
    {
        return new self($name, $label, $urlPattern);
    }

    public static function edit(string $urlPattern, string $label = 'Edit'): self
    {
        return new self('edit', $label, $urlPattern, ActionVariant::Primary, 'edit');
    }

    public static function delete(string $urlPattern, string $label = 'Delete', ?string $confirm = null): self
    {
        return new self('delete', $label, $urlPattern, ActionVariant::Danger, 'trash', $confirm);
    }

    public static function view(string $urlPattern, string $label = 'View'): self
    {
        return new self('view', $label, $urlPattern, ActionVariant::Info, 'eye');
    }

    public static function publish(string $urlPattern, string $label = 'Publish'): self
    {
        return new self('publish', $label, $urlPattern, ActionVariant::Success, 'check');
    }

    public static function archive(string $urlPattern, string $label = 'Archive', ?string $confirm = null): self
    {
        return new self('archive', $label, $urlPattern, ActionVariant::Secondary, 'archive', $confirm);
    }

    public function variant(ActionVariant $variant): self
    {
        return new self($this->name, $this->label, $this->urlPattern, $variant, $this->icon, $this->confirm, $this->condition);
    }

    public function icon(string $icon): self
    {
        return new self($this->name, $this->label, $this->urlPattern, $this->variant, $icon, $this->confirm, $this->condition);
    }

    public function confirm(string $message): self
    {
        return new self($this->name, $this->label, $this->urlPattern, $this->variant, $this->icon, $message, $this->condition);
    }

    /** @param callable(array<string, mixed>): bool $condition */
    public function when(callable $condition): self
    {
        return new self($this->name, $this->label, $this->urlPattern, $this->variant, $this->icon, $this->confirm, $condition);
    }

    /** @param array<string, mixed> $row */
    public function isVisible(array $row): bool
    {
        return null === $this->condition || ($this->condition)($row);
    }

    /** @param array<string, mixed>|string|int $row */
    public function renderUrl(array|string|int $row): string
    {
        if (!is_array($row)) {
            return str_replace('{id}', rawurlencode((string) $row), $this->urlPattern);
        }

        return preg_replace_callback(
            '/\{([A-Za-z_][A-Za-z0-9_]*)\}/',
            static fn(array $match): string => rawurlencode(is_scalar($row[$match[1]] ?? null) ? (string) $row[$match[1]] : ''),
            $this->urlPattern,
        ) ?? $this->urlPattern;
    }

    /**
     * @param array<string, mixed> $row without a row, the address keeps its placeholders
     * @return array{name: string, label: string, url: string, variant: string, icon: string, confirm: string|null}
     */
    public function toArray(array $row = []): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'url' => [] === $row ? $this->urlPattern : $this->renderUrl($row),
            'variant' => $this->variant->value,
            'icon' => $this->icon,
            'confirm' => $this->confirm,
        ];
    }
}
