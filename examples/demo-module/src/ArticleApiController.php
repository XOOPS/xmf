<?php

declare(strict_types=1);

namespace XmfDemo;

use Xmf\Api\ApiController;

/**
 * REST API controller for articles.
 *
 * Demonstrates: ApiController (index, show, store, update, destroy),
 * hydrate/fill pattern, ApiResponse.
 */
class ArticleApiController extends ApiController
{
    protected function tableName(): string
    {
        return 'demo_articles';
    }

    protected function hydrate(array $data): object
    {
        $article = new Article();
        $article->setVar('title', $data['title'] ?? '');
        $article->setVar('body', $data['body'] ?? '');
        if (isset($data['author_email'])) {
            $article->setVar('author_email', $data['author_email']);
        }
        if (isset($data['category_id'])) {
            $article->setVar('category_id', (int) $data['category_id']);
        }
        return $article;
    }

    protected function fill(object $entity, array $data): void
    {
        if (isset($data['title'])) {
            $entity->setVar('title', $data['title']);
        }
        if (isset($data['body'])) {
            $entity->setVar('body', $data['body']);
        }
        if (isset($data['author_email'])) {
            $entity->setVar('author_email', $data['author_email']);
        }
    }
}
