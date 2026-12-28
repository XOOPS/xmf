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
 * The class can render itself as a JSON string.
 *
 * Complements PHP's native \JsonSerializable: Jsonable::toJson() returns the
 * encoded string, while \JsonSerializable::jsonSerialize() returns the shape
 * json_encode() consumes. Implement both (toJson() typically just wraps
 * json_encode($this->jsonSerialize(), $options)).
 *
 * @tier core  @source Laravel Illuminate\Contracts\Support  @requires PHP 8.2+
 */
interface Jsonable
{
    public function toJson(int $options = 0): string;
}
