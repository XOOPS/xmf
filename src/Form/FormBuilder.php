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

namespace Xmf\Form;

/**
 * Template-agnostic form builder.
 *
 * Builds form definitions from field collections. Decoupled from
 * XoopsThemeForm — can render to arrays, Smarty assigns, or be
 * converted to XoopsThemeForm via FormBinder.
 *
 * Usage:
 *   $form = new FormBuilder('post_form', 'Edit Post', 'admin/post.php');
 *   $form->add(new Text('title', 'Title', required: true));
 *   $form->add(new Textarea('body', 'Content', rows: 10));
 *   $form->add(new Select('status', 'Status', options: [...], default: 'draft'));
 *
 *   // Get all fields as arrays for Smarty templates
 *   $data = $form->toArray();
 *
 *   // Or convert to XoopsThemeForm for legacy rendering
 *   $xoopsForm = FormBinder::toXoopsForm($form, $entity);
 */
final class FormBuilder
{
    /** @var array<string, FieldInterface> */
    private array $fields = [];

    /** @var list<string> */
    private array $fieldOrder = [];

    public function __construct(
        private readonly string $name,
        private readonly string $title,
        private readonly string $action,
        private readonly string $method = 'POST',
    ) {
    }

    /**
     * Add a field to the form.
     */
    public function add(FieldInterface $field): self
    {
        $name = $field->getName();
        if (!isset($this->fields[$name])) {
            $this->fieldOrder[] = $name;
        }
        $this->fields[$name] = $field;

        return $this;
    }

    /**
     * Get a field by name.
     */
    public function get(string $name): ?FieldInterface
    {
        return $this->fields[$name] ?? null;
    }

    /**
     * Check if a field exists.
     */
    public function has(string $name): bool
    {
        return isset($this->fields[$name]);
    }

    /**
     * Remove a field by name.
     */
    public function remove(string $name): self
    {
        unset($this->fields[$name]);
        $this->fieldOrder = array_values(array_filter(
            $this->fieldOrder,
            static fn(string $n): bool => $n !== $name,
        ));

        return $this;
    }

    /**
     * Get all fields in insertion order.
     *
     * @return list<FieldInterface>
     */
    public function fields(): array
    {
        $result = [];
        foreach ($this->fieldOrder as $name) {
            if (isset($this->fields[$name])) {
                $result[] = $this->fields[$name];
            }
        }

        return $result;
    }

    /**
     * Get form name.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get form title.
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * Get form action URL.
     */
    public function getAction(): string
    {
        return $this->action;
    }

    /**
     * Get form method (GET or POST).
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * Convert entire form definition to an array for template rendering.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $fields = [];
        foreach ($this->fields() as $field) {
            $fields[] = $field->toArray();
        }

        return [
            'name' => $this->name,
            'title' => $this->title,
            'action' => $this->action,
            'method' => $this->method,
            'fields' => $fields,
        ];
    }
}
