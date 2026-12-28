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
 * Stock HTML responder: the HTML sibling of JsonResponder. Maps a Payload's
 * application status onto an HTTP fragment response — `output['html']`
 * becomes the response body, `output['cache']` overrides the default
 * no-store Cache-Control header.
 *
 *   success   → 200 html          not_valid → 422 html
 *   created   → 201 html          forbidden → 403 html
 *   not_found → 404 html          none      → 204 (empty)
 *
 * A Payload with forwardTo set answers 303 with a Location header instead
 * of rendering — the Xadr-style internal-forward convention.
 *
 * @tier extended
 */
final readonly class HtmlResponder implements ResponderInterface
{
    public function respond(HttpRequest $request, Payload $payload): HttpResponse
    {
        if (null !== $payload->forwardTo) {
            return new HttpResponse(303, null, ['Location' => $payload->forwardTo]);
        }

        $statusMap = [
            Payload::SUCCESS   => 200,
            Payload::CREATED   => 201,
            Payload::NOT_VALID => 422,
            Payload::FORBIDDEN => 403,
            Payload::NOT_FOUND => 404,
            Payload::NONE      => 204,
        ];

        return new HttpResponse(
            $statusMap[$payload->status] ?? 200,
            (string) ($payload->output['html'] ?? ''),
            [
                'Content-Type'  => 'text/html; charset=utf-8',
                'Cache-Control' => $payload->output['cache'] ?? 'private, no-store',
                'Vary'          => 'HX-Request, X-Requested-Fragment, X-Alpine-Target',
            ],
        );
    }
}
