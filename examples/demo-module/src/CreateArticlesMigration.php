<?php

declare(strict_types=1);

namespace XmfDemo;

use Xmf\Database\Migration;

/**
 * Creates the articles and categories tables.
 *
 * Demonstrates: Migration (createTable, addColumn, addIndex, dropColumn),
 * MigrationRunner (migrate, rollback).
 */
class CreateArticlesMigration extends Migration
{
    public function version(): string
    {
        return '1.0.0';
    }

    public function up(\XoopsDatabase $db): void
    {
        $this->createTable($db, 'demo_articles', [
            'article_id' => 'INT AUTO_INCREMENT PRIMARY KEY',
            'category_id' => 'INT NOT NULL DEFAULT 0',
            'uid' => 'INT NOT NULL DEFAULT 0',
            'title' => 'VARCHAR(255) NOT NULL',
            'body' => 'TEXT',
            'author_email' => 'VARCHAR(255)',
            'status' => 'TINYINT NOT NULL DEFAULT 0',
            'weight' => 'INT NOT NULL DEFAULT 0',
            'date_created' => 'INT NOT NULL DEFAULT 0',
            'date_updated' => 'INT NOT NULL DEFAULT 0',
            'date_publish' => 'INT NOT NULL DEFAULT 0',
            'date_expire' => 'INT NOT NULL DEFAULT 0',
        ]);

        $this->addIndex($db, 'demo_articles', 'idx_category', ['category_id']);
        $this->addIndex($db, 'demo_articles', 'idx_status', ['status']);

        $this->createTable($db, 'demo_categories', [
            'category_id' => 'INT AUTO_INCREMENT PRIMARY KEY',
            'parent_id' => 'INT NOT NULL DEFAULT 0',
            'name' => 'VARCHAR(255) NOT NULL',
            'weight' => 'INT NOT NULL DEFAULT 0',
        ]);
    }

    public function down(\XoopsDatabase $db): void
    {
        $db->exec('DROP TABLE IF EXISTS ' . $db->prefix('demo_articles'));
        $db->exec('DROP TABLE IF EXISTS ' . $db->prefix('demo_categories'));
    }
}
