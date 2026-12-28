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

/**
 * The class can render itself as a plain associative array.
 *
 * Universal marker adopted from the Laravel contracts family
 * (Illuminate\Contracts\Support\Arrayable). DTOs, XBO entities, and value
 * objects implement this so serializers (JSON, JSON-LD, API responses) have a
 * single, predictable extraction point instead of ad-hoc getToArray() variants.
 *
 * @tier core  @source Laravel Illuminate\Contracts\Support  @requires PHP 8.2+
 */
interface Arrayable
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
