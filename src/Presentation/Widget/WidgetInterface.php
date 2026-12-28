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

namespace Xmf\Presentation\Widget;

/** @tier extended */
interface WidgetInterface
{
    public function name(): string;

    public function title(): string;

    public function category(): string;

    public function propSchema(): PropSchema;

    /** @return array<string, mixed> */
    public function props(): array;

    /** @return array<string, mixed> */
    public function getData(): array;

    public function isVisible(): bool;

    /**
     * @param array<string, mixed>|null $precomputedData
     * @return array<string, mixed>
     */
    public function toViewModel(?array $precomputedData = null): array;
}
