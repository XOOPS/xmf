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

namespace Xmf\Http\Adr;

use Xmf\Http\Message\HttpRequest;

/**
 * One Action class per route (Pillar A-3). The Action orchestrates the
 * domain (in XBO terms: dispatches a use case) and reports a typed Payload;
 * it never builds HTTP responses — that is the Responder's job.
 *
 * @tier extended
 */
interface ActionInterface
{
    public function __invoke(HttpRequest $request): Payload;
}
