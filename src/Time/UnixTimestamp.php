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

namespace Xmf\Time;

/**
 * Canonical timestamp utility for XMF infrastructure.
 *
 * All XMF timestamps are stored as Unix epoch seconds (UTC integers).
 * This helper provides consistent creation, arithmetic, and normalization.
 *
 * Usage:
 *   $now = UnixTimestamp::now();
 *   $future = UnixTimestamp::addSeconds(3600);              // 1 hour from now
 *   $past = UnixTimestamp::addSeconds(-86400, $someTime);  // 1 day before $someTime
 *   $normalized = UnixTimestamp::normalize($dbValue);       // mixed → ?int
 */
final class UnixTimestamp
{
    /**
     * Get the current Unix epoch seconds.
     */
    public static function now(): int
    {
        return time();
    }

    /**
     * Offset a timestamp by a number of seconds.
     *
     * @param int $seconds Positive for future, negative for past
     * @param int|null $base Base timestamp; null means "now"
     * @return int The resulting timestamp
     */
    public static function addSeconds(int $seconds, ?int $base = null): int
    {
        return ($base ?? time()) + $seconds;
    }

    /**
     * Normalize a mixed database value to a nullable int timestamp.
     *
     * Handles int, numeric string, float, null, and empty string.
     * Returns null for null, empty string, or '0'.
     * Otherwise casts to int.
     *
     * @param int|string|float|null $value
     */
    public static function normalize(int|string|float|null $value): ?int
    {
        if ($value === null || $value === '' || $value === '0' || $value === 0) {
            return null;
        }

        return (int) $value;
    }

    /**
     * Format a Unix timestamp as a human-readable date string.
     *
     * @param int $timestamp Unix epoch seconds
     * @param string $format PHP date() format string
     */
    public static function format(int $timestamp, string $format = 'Y-m-d H:i:s'): string
    {
        return date($format, $timestamp);
    }

    /**
     * Check if a timestamp is in the past.
     */
    public static function isPast(int $timestamp): bool
    {
        return $timestamp < time();
    }

    /**
     * Check if a timestamp is in the future.
     */
    public static function isFuture(int $timestamp): bool
    {
        return $timestamp > time();
    }
}
