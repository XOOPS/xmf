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

namespace Xmf\Routing\Exception;

final class MethodNotAllowed extends \RuntimeException
{
    /**
     * @param list<string> $allowedMethods
     */
    public function __construct(public readonly string $path, public readonly array $allowedMethods)
    {
        parent::__construct(sprintf(
            'Method not allowed for %s. Allowed: %s',
            $path,
            implode(', ', $allowedMethods),
        ));
    }
}
