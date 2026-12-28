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
use Xmf\Http\Message\HttpResponse;

/**
 * Maps a typed Payload onto the transport (Pillar A-3): status → HTTP code,
 * output/errors → body, content negotiation if desired. This is the ONLY
 * place application vocabulary becomes HTTP.
 *
 * @tier extended
 */
interface ResponderInterface
{
    public function respond(HttpRequest $request, Payload $payload): HttpResponse;
}
