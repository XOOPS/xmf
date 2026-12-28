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

namespace Xmf\Routing\SlugResolver;

use Xmf\Routing\SlugResolver\Exception\SlugCollisionException;

final class DbSlugResolver implements SlugResolverInterface
{
    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly string $table = 'xmf_slugs',
    ) {
    }

    public function resolve(string $slug): ?ResolvedSlug
    {
        $normalizedSlug = $this->normalizeSlug($slug);
        if ($normalizedSlug === '') {
            return null;
        }

        $row = $this->findBySlug($normalizedSlug);
        if ($row === null) {
            return null;
        }

        $isCanonical = (int) ($row['is_canonical'] ?? 0) === 1;
        $canonicalSlug = null;
        if (!$isCanonical) {
            $canonicalRow = $this->findCanonicalRow(
                (string) ($row['module'] ?? ''),
                (string) ($row['entity_type'] ?? ''),
                (int) ($row['entity_id'] ?? 0),
            );
            $canonicalSlug = is_array($canonicalRow) ? (string) ($canonicalRow['slug'] ?? '') : null;
            if ($canonicalSlug === '') {
                $canonicalSlug = null;
            }
        }

        return new ResolvedSlug(
            slug: (string) ($row['slug'] ?? ''),
            module: (string) ($row['module'] ?? ''),
            entityType: (string) ($row['entity_type'] ?? ''),
            entityId: (int) ($row['entity_id'] ?? 0),
            isCanonical: $isCanonical,
            canonicalSlug: $canonicalSlug,
        );
    }

    public function publish(string $module, string $entityType, int $entityId, string $slug): void
    {
        $module = trim($module);
        $entityType = trim($entityType);
        $normalizedSlug = $this->normalizeSlug($slug, requireValue: true);

        if ($module === '' || $entityType === '') {
            throw new \InvalidArgumentException('Module and entity type are required to publish a slug.');
        }
        if ($entityId <= 0) {
            throw new \InvalidArgumentException('Entity ID must be a positive integer.');
        }

        // The unique slug key is the integrity boundary. We preflight for clearer
        // errors, then still translate an insert race into SlugCollisionException
        // instead of holding a SELECT ... FOR UPDATE lock for every publish.
        $this->transaction(function () use ($module, $entityType, $entityId, $normalizedSlug): void {
            $existingRow = $this->findBySlug($normalizedSlug);
            if ($existingRow !== null && !$this->rowBelongsToEntity($existingRow, $module, $entityType, $entityId)) {
                throw new SlugCollisionException(sprintf(
                    'Slug "%s" is already assigned to %s:%s:%d.',
                    $normalizedSlug,
                    (string) ($existingRow['module'] ?? ''),
                    (string) ($existingRow['entity_type'] ?? ''),
                    (int) ($existingRow['entity_id'] ?? 0),
                ));
            }

            $table = $this->tableName();
            $this->mustExec(sprintf(
                'UPDATE `%s` SET `is_canonical` = 0 WHERE `module` = %s AND `entity_type` = %s AND `entity_id` = %d',
                $table,
                $this->quote($module),
                $this->quote($entityType),
                $entityId,
            ));

            $createdAt = time();

            if ($existingRow !== null) {
                $this->mustExec(sprintf(
                    'UPDATE `%s` SET `module` = %s, `entity_type` = %s, `entity_id` = %d, `is_canonical` = 1, `created_at` = %d WHERE `slug` = %s',
                    $table,
                    $this->quote($module),
                    $this->quote($entityType),
                    $entityId,
                    $createdAt,
                    $this->quote($normalizedSlug),
                ));

                return;
            }

            try {
                $this->mustExec(sprintf(
                    'INSERT INTO `%s` (`slug`, `module`, `entity_type`, `entity_id`, `is_canonical`, `created_at`) VALUES (%s, %s, %s, %d, 1, %d)',
                    $table,
                    $this->quote($normalizedSlug),
                    $this->quote($module),
                    $this->quote($entityType),
                    $entityId,
                    $createdAt,
                ));
            } catch (\RuntimeException $exception) {
                $conflictRow = $this->findBySlug($normalizedSlug);
                if ($conflictRow !== null && !$this->rowBelongsToEntity($conflictRow, $module, $entityType, $entityId)) {
                    throw new SlugCollisionException(sprintf(
                        'Slug "%s" is already assigned to %s:%s:%d.',
                        $normalizedSlug,
                        (string) ($conflictRow['module'] ?? ''),
                        (string) ($conflictRow['entity_type'] ?? ''),
                        (int) ($conflictRow['entity_id'] ?? 0),
                    ), 0, $exception);
                }

                throw $exception;
            }
        });
    }

    public function forget(string $module, string $entityType, int $entityId): void
    {
        $module = trim($module);
        $entityType = trim($entityType);

        if ($module === '' || $entityType === '' || $entityId <= 0) {
            return;
        }

        $this->transaction(function () use ($module, $entityType, $entityId): void {
            $this->mustExec(sprintf(
                'DELETE FROM `%s` WHERE `module` = %s AND `entity_type` = %s AND `entity_id` = %d',
                $this->tableName(),
                $this->quote($module),
                $this->quote($entityType),
                $entityId,
            ));
        });
    }

    private function normalizeSlug(string $slug, bool $requireValue = false): string
    {
        $normalized = trim(rawurldecode($slug));
        $normalized = trim($normalized, '/');

        if ($requireValue && $normalized === '') {
            throw new \InvalidArgumentException('Slug must not be empty.');
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findBySlug(string $slug): ?array
    {
        $result = $this->db->query(sprintf(
            'SELECT `slug`, `module`, `entity_type`, `entity_id`, `is_canonical`, `created_at` FROM `%s` WHERE `slug` = %s LIMIT 1',
            $this->tableName(),
            $this->quote($slug),
        ));
        if ($result === false || $result === true) {
            return null;
        }

        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findCanonicalRow(string $module, string $entityType, int $entityId): ?array
    {
        $result = $this->db->query(sprintf(
            'SELECT `slug`, `module`, `entity_type`, `entity_id`, `is_canonical`, `created_at` FROM `%s` WHERE `module` = %s AND `entity_type` = %s AND `entity_id` = %d AND `is_canonical` = 1 LIMIT 1',
            $this->tableName(),
            $this->quote($module),
            $this->quote($entityType),
            $entityId,
        ));
        if ($result === false || $result === true) {
            return null;
        }

        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function rowBelongsToEntity(array $row, string $module, string $entityType, int $entityId): bool
    {
        return (string) ($row['module'] ?? '') === $module
            && (string) ($row['entity_type'] ?? '') === $entityType
            && (int) ($row['entity_id'] ?? 0) === $entityId;
    }

    private function transaction(callable $callback): void
    {
        $started = $this->db->exec('BEGIN') !== false;

        try {
            $callback();

            if ($started && $this->db->exec('COMMIT') === false) {
                throw new \RuntimeException('Could not commit slug transaction.');
            }
        } catch (\Throwable $exception) {
            if ($started) {
                $this->db->exec('ROLLBACK');
            }

            throw $exception;
        }
    }

    private function mustExec(string $sql): void
    {
        if ($this->db->exec($sql) === false) {
            throw new \RuntimeException('Slug query failed: ' . $sql);
        }
    }

    private function tableName(): string
    {
        return $this->db->prefix($this->table);
    }

    private function quote(string $value): string
    {
        return $this->db->quote($value);
    }
}
