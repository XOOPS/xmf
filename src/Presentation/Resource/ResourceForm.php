<?php

declare(strict_types=1);

namespace Xmf\Presentation\Resource;

use Xmf\Enum\DataType;
use Xmf\Form\Field\Date;
use Xmf\Form\Field\Email;
use Xmf\Form\Field\Number;
use Xmf\Form\Field\Text;
use Xmf\Form\Field\Textarea;
use Xmf\Form\FieldInterface;
use Xmf\Form\FormBinder;
use Xmf\Form\FormBuilder;
use Xmf\Reflection\FieldDefinitionReader;
use Xmf\Validation\Rule\MaxLength;
use Xmf\Validation\Rule\Required;
use Xmf\Validation\RuleInterface;
use Xmf\Validation\ValidationResult;
use Xmf\Validation\Validator;

/**
 * PROTOTYPE — schema-driven admin "Resource" form (the write path).
 *
 * @experimental Not covered by the BC promise; the companion to
 *   {@see ResourceListing}. It reuses the canonical, CSS-agnostic
 *   {@see FormBuilder} — it does not render HTML. A module gives it an entity
 *   (blank for create, loaded for edit) and gets a form view-model the active
 *   theme renders; the same declaration binds a submission back onto the
 *   entity for the handler to save.
 *
 *   $form = new ResourceForm($post, 'post.php?op=save', idField: 'post_id');
 *   $xoopsTpl->assign('form', $form->hide('created_at')->view());   // theme renders inputs
 *   // on submit:
 *   $handler->insert($form->bind(\Xmf\Request::getArray('post', [], 'post')));
 *
 * Fields are auto-derived from the entity's `XoopsObject` vars via
 * {@see FieldDefinitionReader} (the retrofit path — temporal → date, integer →
 * number, long text → textarea, email → email, else text), or the builder can
 * be customised before rendering. Values are seeded from the entity, so an
 * edit form is pre-filled with no extra code.
 */
final class ResourceForm
{
    /** @var list<string> */
    private array $hidden = [];

    /** @var array<string, list<RuleInterface>> */
    private array $customRules = [];

    private ?FormBuilder $builder = null;

    public function __construct(
        private readonly \XoopsObject $entity,
        private readonly string $action,
        private readonly string $idField = 'id',
        private string $title = 'Edit',
    ) {
    }

    public function hide(string ...$fields): self
    {
        $this->hidden = array_merge($this->hidden, $fields);

        return $this;
    }

    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    /** Declare validation rules for a field (Required, Regex, InList, …). */
    public function rules(string $field, RuleInterface ...$rules): self
    {
        $this->customRules[$field] = array_merge($this->customRules[$field] ?? [], $rules);

        return $this;
    }

    /** Shorthand: mark one or more fields required. */
    public function required(string ...$fields): self
    {
        foreach ($fields as $field) {
            $this->rules($field, new Required());
        }

        return $this;
    }

    /**
     * Validate a submission. `MaxLength` rules are auto-derived from each
     * string field's declared max (the entity's `initVar` length); declared
     * rules ({@see self::rules()}/{@see self::required()}) are added on top.
     * The caller checks the result, then re-renders with errors or binds+saves.
     *
     * @param array<string, mixed> $data
     */
    public function validate(array $data): ValidationResult
    {
        $validator = new Validator();
        foreach ($this->builder()->fields() as $field) {
            $name = $field->getName();
            $meta = $field->toArray();

            if (
                in_array($meta['type'], ['text', 'email', 'textarea'], true)
                && array_key_exists('maxLength', $meta)
                && is_int($meta['maxLength']) && $meta['maxLength'] > 0
            ) {
                $validator->addRule($name, new MaxLength($meta['maxLength']));
            }

            foreach ($this->customRules[$name] ?? [] as $rule) {
                $validator->addRule($name, $rule);
            }
        }

        return $validator->validate($data);
    }

    /**
     * CSS-agnostic form view-model: the FormBuilder array, the primary-key
     * carrier, a CSRF token (theme renders it hidden), and — when a failed
     * {@see ValidationResult} is supplied — field errors for re-render.
     *
     * @return array<string, mixed>
     */
    public function view(?ValidationResult $result = null): array
    {
        $data = $this->builder()->toArray();
        $data['idField'] = $this->idField;
        $data['idValue'] = $this->entity->getVar($this->idField);
        $data['csrf'] = $this->csrfToken();
        $data['errors'] = $result === null ? [] : $this->errorsByField($result);

        return $data;
    }

    /**
     * @return array<string, list<string>> field name → messages
     */
    private function errorsByField(ValidationResult $result): array
    {
        $errors = [];
        foreach ($result->getViolations() as $violation) {
            $errors[$violation->field][] = $violation->message;
        }

        return $errors;
    }

    /**
     * Bind a submitted request array onto the entity, ready to persist.
     * (The caller checks CSRF before calling this and hands the result to the
     * handler/repository — the façade never persists.)
     *
     * @param array<string, mixed> $data
     */
    public function bind(array $data): \XoopsObject
    {
        FormBinder::bindRequest($this->builder(), $this->entity, $data);

        return $this->entity;
    }

    /** The underlying form primitive, available for customisation before rendering. */
    public function builder(): FormBuilder
    {
        if ($this->builder !== null) {
            return $this->builder;
        }

        $builder = new FormBuilder('resource_form', $this->title, $this->action);
        foreach ((new FieldDefinitionReader())->readFromObject($this->entity) as $name => $meta) {
            if ($name === $this->idField || in_array($name, $this->hidden, true)) {
                continue;
            }
            $field = $this->fieldFor($name, $meta);
            if ($field !== null) {
                $builder->add($field);
            }
        }

        return $this->builder = $builder;
    }

    /**
     * @param array{value: mixed, data_type: int, maxlength: int, options: mixed} $meta
     */
    private function fieldFor(string $name, array $meta): ?FieldInterface
    {
        $label = ucwords(str_replace('_', ' ', $name));
        $type = DataType::tryFromLegacy((int) $meta['data_type']);
        $value = $meta['value'];
        $maxLength = ((int) ($meta['maxlength'] ?? 0)) ?: 255;

        return match ($type) {
            DataType::ArrayType, DataType::Other, DataType::Source => null, // not simple inputs — skip in the prototype
            DataType::ShortTime, DataType::MediumTime => new Date($name, $label, false, (int) (is_numeric($value) ? $value : 0)),
            DataType::Integer => new Number($name, $label, false, is_numeric($value) ? $value + 0 : 0),
            DataType::TxtArea => new Textarea($name, $label, false, (string) (is_scalar($value) ? $value : '')),
            DataType::Email   => new Email($name, $label, false, (string) (is_scalar($value) ? $value : ''), $maxLength),
            default           => new Text($name, $label, false, (string) (is_scalar($value) ? $value : ''), $maxLength),
        };
    }

    /**
     * @return array{name: string, value: string}|null
     */
    private function csrfToken(): ?array
    {
        $security = $GLOBALS['xoopsSecurity'] ?? null;
        if (is_object($security) && method_exists($security, 'createToken')) {
            return ['name' => 'XOOPS_TOKEN_REQUEST', 'value' => (string) $security->createToken()];
        }

        return null;
    }
}
