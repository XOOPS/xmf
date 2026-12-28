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
 * Exception carrying the full ValidationResult.
 *
 * Extends InvalidArgumentException since validation failures
 * are fundamentally about invalid input data.
 *
 * @tier     core
 */
final class ValidationException extends \InvalidArgumentException
{
    public function __construct(
        public readonly ValidationResult $result,
        string $message = 'Validation failed',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        $violations = $result->getViolations();
        if ($violations !== []) {
            $message .= ': ' . $violations[0]->message;
            $remaining = count($violations) - 1;
            if ($remaining > 0) {
                $message .= sprintf(' (+%d more)', $remaining);
            }
        }

        parent::__construct($message, $code, $previous);
    }
}
