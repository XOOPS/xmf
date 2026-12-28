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

namespace Xmf\Repository;

use Xmf\Validation\AttributeValidator;
use Xmf\Validation\ValidationResult;

/**
 * Opt-in validation for handlers via #[Validate] attributes.
 *
 * Provides validateBeforeSave() that reads #[Validate] attributes from
 * the entity and returns a ValidationResult. The handler controls when
 * validation runs — typically in beforeSave().
 *
 * Usage:
 *   class PostHandler extends \XoopsPersistableObjectHandler {
 *       use HandlerTrait;
 *       use ValidatingHandlerTrait;
 *
 *       protected function beforeSave(object $entity): bool {
 *           $result = $this->validateBeforeSave($entity);
 *           if ($result->failed()) {
 *               $this->validationErrors = $result;
 *               return false;
 *           }
 *           return true;
 *       }
 *   }
 *
 * @tier 2 (extended — uses Core Validation + Repository)
 */
trait ValidatingHandlerTrait
{
    /**
     * Last validation result from validateBeforeSave().
     *
     * Accessible by the module developer for error display (e.g., form redisplay).
     */
    protected ?ValidationResult $lastValidationResult = null;

    /**
     * Validate an entity using its #[Validate] attributes.
     *
     * Returns ValidationResult — caller decides what to do on failure.
     * Does NOT throw — the handler controls error handling.
     */
    protected function validateBeforeSave(object $entity): ValidationResult
    {
        $this->lastValidationResult = AttributeValidator::validate($entity);

        return $this->lastValidationResult;
    }

    /**
     * Get the last validation result.
     *
     * Returns null if validateBeforeSave() has not been called yet.
     */
    public function getLastValidationResult(): ?ValidationResult
    {
        return $this->lastValidationResult;
    }
}
