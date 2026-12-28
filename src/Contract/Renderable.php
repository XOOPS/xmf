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
 * The class can render itself to a string representation (e.g. a view/widget).
 *
 * Adopted from Illuminate\Contracts\Support\Renderable. Note the existing
 * Xmf\Presentation\Widget\RenderableWidgetInterface is a widget-specific
 * specialisation; new widgets may extend this universal contract.
 *
 * @tier core  @source Laravel Illuminate\Contracts\Support  @requires PHP 8.2+
 */
interface Renderable
{
    public function render(): string;
}
