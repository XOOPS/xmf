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

namespace Xmf\Rating;

use Xmf\Api\ApiResponse;
use Xmf\Enum\RatingStyle;

/**
 * REST API controller for the rating subsystem.
 *
 * Accepts associative-array request params and returns ApiResponse objects.
 * Does NOT extend the base ApiController because ratings use RatingManager
 * (a dedicated service) rather than a generic RepositoryInterface.
 *
 * @tier infrastructure
 */
final class RatingApiController
{
    public function __construct(private readonly RatingManager $manager)
    {
    }

    /**
     * Record (or update) a rating.
     *
     * Required params: module, entityType, entityId, uid, value, style.
     * Optional params: ipAddress.
     *
     * @param array<string, mixed> $params
     */
    public function rate(array $params): ApiResponse
    {
        $module     = $this->string($params, 'module');
        $entityType = $this->string($params, 'entityType');
        $entityId   = $this->int($params, 'entityId');
        $uid        = $this->int($params, 'uid');
        $value      = $this->string($params, 'value');
        $styleRaw   = $this->string($params, 'style');

        // Validate required fields
        $missing = [];
        if ($module === '') {
            $missing[] = 'module';
        }
        if ($entityType === '') {
            $missing[] = 'entityType';
        }
        if ($entityId === null) {
            $missing[] = 'entityId';
        }
        if ($uid === null) {
            $missing[] = 'uid';
        }
        if ($value === '') {
            $missing[] = 'value';
        }
        if ($styleRaw === '') {
            $missing[] = 'style';
        }

        if ($missing !== []) {
            return new ApiResponse(
                success: false,
                message: 'Missing required fields: ' . implode(', ', $missing),
                statusCode: 400,
            );
        }

        /** @var int $entityId — validated non-null above */
        /** @var int $uid — validated non-null above */

        $style = RatingStyle::tryFrom($styleRaw);
        if ($style === null) {
            return new ApiResponse(
                success: false,
                message: 'Invalid rating style: ' . $styleRaw,
                statusCode: 400,
            );
        }

        $ipAddress = $this->string($params, 'ipAddress');

        $this->manager->record($module, $entityType, $entityId, $uid, $value, $style, $ipAddress);

        $aggregate = $this->manager->aggregate($module, $entityType, $entityId);

        return new ApiResponse(success: true, data: ['aggregate' => $aggregate]);
    }

    /**
     * Retrieve the aggregate statistics for an entity.
     */
    public function aggregate(string $module, string $entityType, int $entityId): ApiResponse
    {
        $aggregate = $this->manager->aggregate($module, $entityType, $entityId);

        return new ApiResponse(success: true, data: ['aggregate' => $aggregate]);
    }

    /**
     * Extract a string param, returning '' when absent or non-string.
     *
     * @param array<string, mixed> $params
     */
    private function string(array $params, string $key): string
    {
        $val = $params[$key] ?? '';

        return is_string($val) ? $val : (is_int($val) || is_float($val) ? (string) $val : '');
    }

    /**
     * Extract an integer param, returning null when absent or non-numeric.
     *
     * @param array<string, mixed> $params
     */
    private function int(array $params, string $key): ?int
    {
        $val = $params[$key] ?? null;
        if ($val === null) {
            return null;
        }
        if (is_int($val)) {
            return $val;
        }
        if (is_string($val) && ctype_digit($val)) {
            return (int) $val;
        }

        return null;
    }
}
