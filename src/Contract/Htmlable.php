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
 * The class can render itself as a trusted, already-escaped HTML string.
 *
 * A value returned by toHtml() is a promise that the string is safe to emit
 * without further escaping — templates may print it verbatim. Do NOT implement
 * this on anything carrying unescaped user input.
 *
 * @tier core  @source Laravel Illuminate\Contracts\Support  @requires PHP 8.2+
 */
interface Htmlable
{
    public function toHtml(): string;
}
