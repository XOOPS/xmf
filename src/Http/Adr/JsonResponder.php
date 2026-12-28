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
 * Stock JSON responder: the default application-status → HTTP mapping.
 *
 *   success   → 200 {output}          not_valid → 422 {"errors": {...}}
 *   created   → 201 {output}          forbidden → 403 {"errors": {...}}
 *   not_found → 404 {"errors": {...}} none      → 204 (already responded)
 *   custom    → 200 {output}   (override statusMap in a subclass responder)
 *
 * @tier extended
 */
readonly class JsonResponder implements ResponderInterface
{
    public function respond(HttpRequest $request, Payload $payload): HttpResponse
    {
        if ($payload->is(Payload::NONE)) {
            return HttpResponse::noContent();
        }

        $status = $this->statusMap()[$payload->status] ?? 200;

        return $payload->errors === []
            ? HttpResponse::json($payload->output, $status)
            : HttpResponse::json(['errors' => $payload->errors], $status);
    }

    /** @return array<string, int> application status → HTTP status */
    protected function statusMap(): array
    {
        return [
            Payload::SUCCESS => 200,
            Payload::CREATED => 201,
            Payload::NOT_FOUND => 404,
            Payload::NOT_VALID => 422,
            Payload::FORBIDDEN => 403,
        ];
    }
}
