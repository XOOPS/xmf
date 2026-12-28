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

/**
 * Collects constraint violations and provides pass/fail outcome.
 *
 * Immutable after construction.
 *
 * @tier     core
 */
final readonly class ValidationResult implements \JsonSerializable
{
    /** @var list<ConstraintViolation> */
    private array $violations;

    /** @param list<ConstraintViolation> $violations */
    public function __construct(array $violations = [])
    {
        $this->violations = $violations;
    }

    public function passed(): bool
    {
        return $this->violations === [];
    }

    public function failed(): bool
    {
        return $this->violations !== [];
    }

    /** @return list<ConstraintViolation> */
    public function getViolations(): array
    {
        return $this->violations;
    }

    /** @return list<ConstraintViolation> */
    public function getViolationsFor(string $field): array
    {
        return array_values(
            array_filter(
                $this->violations,
                static fn(ConstraintViolation $v): bool => $v->field === $field,
            )
        );
    }

    public function count(): int
    {
        return count($this->violations);
    }

    /**
     * Merge two results into a new combined result.
     */
    public function merge(self $other): self
    {
        return new self([...$this->violations, ...$other->violations]);
    }

    /**
     * Throw ValidationException if validation failed.
     *
     * @throws ValidationException
     */
    public function throwOnFailure(): void
    {
        if ($this->failed()) {
            throw new ValidationException($this);
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'passed' => $this->passed(),
            'violations' => array_map(
                static fn(ConstraintViolation $v): array => $v->jsonSerialize(),
                $this->violations,
            ),
        ];
    }
}
