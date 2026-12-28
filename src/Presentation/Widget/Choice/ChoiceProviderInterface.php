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

namespace Xmf\Presentation\Widget\Choice;

/**
 * Reads the choices of a field when somebody edits it, for example the competitions of a site.
 *
 * It is a help for the editor and no protection: the widget itself checks what a visitor may see.
 *
 * @tier extended
 */
interface ChoiceProviderInterface
{
    /**
     * Choices that this person may see, at most $query->limit.
     *
     * @return list<Choice>
     */
    public function choices(ChoiceQuery $query): array;

    /**
     * The choice of a value that is stored already, or null if it does not exist
     * any more or this person may not see it.
     */
    public function choice(string $value, ChoiceQuery $query): ?Choice;
}
