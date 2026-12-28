<?php

declare(strict_types=1);

namespace XmfDemo;

use Xmf\Repository\HandlerTrait;
use Xmf\Repository\TemporalQueryTrait;

/**
 * Handler for Article objects with lifecycle hooks and temporal queries.
 *
 * Demonstrates:
 * - HandlerTrait:        beforeSave/afterSave/beforeDelete/afterDelete hooks
 * - TemporalQueryTrait:  publish-window filtering (date_publish/date_expire)
 */
class ArticleHandler extends \XoopsPersistableObjectHandler
{
    use HandlerTrait;
    use TemporalQueryTrait;

    public function __construct(\XoopsDatabase $db)
    {
        parent::__construct($db, 'demo_articles', Article::class, 'article_id', 'title');
    }

    protected function beforeSave(object $entity): bool
    {
        $now = time();
        $entity->setVar('date_updated', $now);
        if ($entity->isNew()) {
            $entity->setVar('date_created', $now);
        }
        return true;
    }
}
