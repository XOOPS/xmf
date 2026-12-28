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

namespace Xmf\Validation;

use Xmf\Event\EventBus;
use Xmf\Validation\Event\ValidationFailed;
use Xmf\Validation\Event\ValidationPassed;

/**
 * Orchestrates validation rules per field and produces a ValidationResult.
 *
 * Collects ALL violations (non-fail-fast), dispatches lifecycle events
 * when an EventBus is available.
 *
 * @tier     core
 */
final class Validator
{
    /** @var array<string, list<RuleInterface>> */
    private array $rules = [];

    public function __construct(
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    /**
     * Add a rule for a field.
     */
    public function addRule(string $field, RuleInterface $rule): self
    {
        $this->rules[$field][] = $rule;

        return $this;
    }

    /**
     * Add multiple rules for a field at once.
     *
     * @param RuleInterface[] $rules
     */
    public function addRules(string $field, array $rules): self
    {
        foreach ($rules as $rule) {
            $this->addRule($field, $rule);
        }

        return $this;
    }

    /**
     * Validate a data array against all registered rules.
     *
     * Collects ALL violations — does not stop at the first failure.
     *
     * @param array<string, mixed> $data
     */
    public function validate(array $data): ValidationResult
    {
        $violations = [];

        foreach ($this->rules as $field => $rules) {
            $value = $data[$field] ?? null;
            foreach ($rules as $rule) {
                $violation = $rule->validate($value, $field);
                if ($violation !== null) {
                    $violations[] = $violation;
                }
            }
        }

        $result = new ValidationResult($violations);

        if ($this->eventBus !== null) {
            $fields = array_keys($this->rules);
            if ($result->passed()) {
                $this->eventBus->dispatch(new ValidationPassed(
                    fields: $fields,
                ));
            } else {
                $this->eventBus->dispatch(new ValidationFailed(
                    fields: $fields,
                    violationCount: $result->count(),
                    firstMessage: $violations[0]->message,
                ));
            }
        }

        return $result;
    }
}
