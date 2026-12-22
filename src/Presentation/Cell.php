<?php

declare(strict_types=1);

namespace Xmf\Presentation;

/**
 * HTML-free cell view-model. Templates must escape every returned string.
 */
final readonly class Cell
{
    private function __construct(
        public CellType $type,
        public string $text,
        public ?string $url = null,
        public ?string $variant = null,
    ) {
    }

    public static function text(mixed $value, string $emptyText = '—'): self
    {
        if (null === $value || (!is_scalar($value) && !$value instanceof \Stringable)) {
            return new self(CellType::Text, $emptyText);
        }

        return new self(CellType::Text, (string) $value);
    }

    public static function link(mixed $value, string $url): self
    {
        $text = self::text($value, '');

        return new self(CellType::Link, $text->text, $url);
    }

    public static function status(mixed $value, string $variant = 'default'): self
    {
        $text = self::text($value, '');

        return new self(CellType::Status, $text->text, null, $variant);
    }

    /** @return array{type: string, text: string, url: string|null, variant: string|null} */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'text' => $this->text,
            'url' => $this->url,
            'variant' => $this->variant,
        ];
    }
}
