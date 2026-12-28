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

namespace Xmf\Contract;

use Xmf\Api\ApiResponse;

/**
 * The class can convert itself into an ApiResponse.
 *
 * Adopted from Illuminate\Contracts\Support\Responsable. Lets a domain result
 * be returned directly from an Xmf\Api\ApiController action; the controller
 * calls toResponse() to obtain the HTTP payload. Keeps controllers thin and
 * response-shaping in the domain/DTO layer.
 *
 * @tier core  @source Laravel Illuminate\Contracts\Support  @requires PHP 8.2+
 */
interface Responsable
{
    public function toResponse(): ApiResponse;
}
