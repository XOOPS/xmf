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

namespace Xmf\Database;

/**
 * Abstract base for data-correction migrations with audit trails.
 *
 * Constitution VII: Data corrections are explicit migrations with audit trails.
 * Every data correction must be a named DataMigration class with a declared
 * requiresSchemaVersion(), logged in xmf_migrations, and executed under an
 * identified --operator.
 *
 * DataMigration is standalone — it does NOT extend Migration (different concerns).
 * Schema migrations change structure; data migrations correct stored values.
 *
 * The exec() wrapper captures all SQL executed during up()/down() for
 * operation hashing by MigrationRunner.
 *
 * @tier     api
 */
abstract class DataMigration
{
    /** @var string[] SQL statements captured by exec() */
    private array $executedSql = [];
    public function __construct(protected readonly \XoopsDatabase $db,)
    {
    }

    /**
     * Human-readable description of what this migration does.
     */
    abstract public function getDescription(): string;
/**
     * Schema migration version that must be applied before this data migration runs.
     *
     * MigrationRunner verifies this dependency before execution.
     */
    abstract public function requiresSchemaVersion(): string;
/**
     * Unique version identifier for this data migration (e.g., 'data-2026.03.04-backfill-slugs').
     */
    abstract public function getVersion(): string;
/**
     * Whether this migration can be reversed.
     *
     * If false, MigrationRunner will refuse to call down().
     */
    abstract public function isReversible(): bool;
/**
     * Apply the data correction.
     */
    abstract public function up(): void;
/**
     * Reverse the data correction (if isReversible() returns true).
     */
    abstract public function down(): void;
/**
     * Execute a SQL statement, recording it for operation hashing.
     *
     * Use this instead of $this->db->exec() directly so MigrationRunner
     * can compute an operation hash for replay verification.
     */
    protected function exec(string $sql): void
    {
        $this->executedSql[] = $sql;
        $this->db->exec($sql);
    }

    /**
     * Return all SQL statements executed during this migration run.
     *
     * Used by MigrationRunner to compute an operation hash.
     *
     * @return string[]
     */
    public function getExecutedSql(): array
    {
        return $this->executedSql;
    }
}
