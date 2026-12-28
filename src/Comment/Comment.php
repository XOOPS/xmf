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

namespace Xmf\Comment;

use Xmf\Object\ChangeTrackingTrait;
use Xmf\Object\TreeTrait;

/**
 * Generic comment entity — supports nested (threaded) comments for any module.
 *
 * Uses `module_id` (module dirname) + `item_id` (entity primary key) for
 * generic binding. Any module can reuse this entity without duplication.
 *
 * @tier infrastructure
 */
class Comment extends \XoopsObject
{
    use ChangeTrackingTrait;
    use TreeTrait;

    public function __construct()
    {
        $this->initVar('comment_id', XOBJ_DTYPE_INT, 0);
        $this->initVar('module_id', XOBJ_DTYPE_TXTBOX, '');
        $this->initVar('item_id', XOBJ_DTYPE_INT, 0);
        $this->initVar('parent_id', XOBJ_DTYPE_INT, 0);
        $this->initVar('uid', XOBJ_DTYPE_INT, 0);
        $this->initVar('author_name', XOBJ_DTYPE_TXTBOX, '');
        $this->initVar('author_email', XOBJ_DTYPE_TXTBOX, '');
        $this->initVar('content', XOBJ_DTYPE_TXTAREA, '');
        $this->initVar('status', XOBJ_DTYPE_INT, 0);
        $this->initVar('date_created', XOBJ_DTYPE_INT, 0);
        $this->initVar('ip_address', XOBJ_DTYPE_TXTBOX, '');
    }

    /**
     * SQL for creating the xmf_comments table.
     *
     * @param string $prefix Table prefix (e.g., 'xoops_')
     */
    public static function createTableSql(string $prefix = 'xoops'): string
    {
        $table = $prefix . '_xmf_comments';
        return "CREATE TABLE IF NOT EXISTS `{$table}` (
            `comment_id`   INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
            `module_id`    VARCHAR(50) NOT NULL DEFAULT '',
            `item_id`      INT(11) NOT NULL DEFAULT 0,
            `parent_id`    INT(11) NOT NULL DEFAULT 0,
            `uid`          INT(11) NOT NULL DEFAULT 0,
            `author_name`  VARCHAR(255) NOT NULL DEFAULT '',
            `author_email` VARCHAR(255) NOT NULL DEFAULT '',
            `content`      TEXT,
            `status`       TINYINT(3) NOT NULL DEFAULT 0,
            `date_created` INT(11) NOT NULL DEFAULT 0,
            `ip_address`   VARCHAR(45) NOT NULL DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    }
}
