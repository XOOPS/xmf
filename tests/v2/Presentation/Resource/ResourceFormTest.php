<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Resource;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Resource\ResourceForm;
use Xmf\Test\Fixtures\TestArticle;

/**
 * Proves the Phase-2 write-path prototype: declare (entity) → CSS-agnostic
 * form view-model auto-derived from the entity's vars (via
 * FieldDefinitionReader + the canonical Xmf\Form\FormBuilder), and a
 * round-trip bind() that maps a submission back onto the entity for saving.
 */
final class ResourceFormTest extends TestCase
{
    public function testAutoDerivesFormFromEntityAsCssAgnosticViewModel(): void
    {
        $view = (new ResourceForm(new TestArticle(), 'article.php?op=save', 'articleid', 'New Article'))
            ->hide('created_at', 'updated_at', 'created_by')   // groups (ARRAY) is auto-skipped
            ->view();

        self::assertSame('New Article', $view['title']);
        self::assertSame('article.php?op=save', $view['action']);
        self::assertSame('POST', $view['method']);
        self::assertSame('articleid', $view['idField']);
        self::assertSame(0, $view['idValue']);

        $byName = array_column($view['fields'], null, 'name');

        // Types are auto-mapped from XOBJ_DTYPE, semantically (no HTML/classes).
        self::assertSame('text', $byName['title']['type']);
        self::assertSame('textarea', $byName['body']['type']);
        self::assertSame('number', $byName['category_id']['type']);
        self::assertSame('text', $byName['status']['type']);

        // idField, hidden fields, and non-simple (ARRAY) fields are excluded.
        self::assertArrayNotHasKey('articleid', $byName);
        self::assertArrayNotHasKey('created_at', $byName);
        self::assertArrayNotHasKey('groups', $byName);

        // No framework chrome / markup in the emitted model.
        self::assertStringNotContainsString('<', json_encode($view, JSON_THROW_ON_ERROR));
    }

    public function testBindMapsSubmissionOntoEntity(): void
    {
        $form = new ResourceForm(new TestArticle(), 'article.php?op=save', 'articleid');

        $entity = $form->bind([
            'title' => 'Hello',
            'body' => 'Body text',
            'category_id' => 7,
            'status' => 'published',
        ]);

        self::assertInstanceOf(TestArticle::class, $entity);
        self::assertSame('Hello', $entity->getVar('title'));
        self::assertSame('Body text', $entity->getVar('body'));
        self::assertSame(7, $entity->getVar('category_id'));   // number field → numeric
        self::assertSame('published', $entity->getVar('status'));
    }

    public function testCsrfTokenIsEmittedWhenXoopsSecurityIsAvailable(): void
    {
        $previous = $GLOBALS['xoopsSecurity'] ?? null;
        $GLOBALS['xoopsSecurity'] = new class {
            public function createToken(): string
            {
                return 'tok_123';
            }
        };

        try {
            $view = (new ResourceForm(new TestArticle(), 'a.php?op=save', 'articleid'))->view();
            self::assertIsArray($view['csrf']);
            self::assertSame('XOOPS_TOKEN_REQUEST', $view['csrf']['name']);
            self::assertSame('tok_123', $view['csrf']['value']);
        } finally {
            if ($previous === null) {
                unset($GLOBALS['xoopsSecurity']);
            } else {
                $GLOBALS['xoopsSecurity'] = $previous;
            }
        }
    }

    public function testValidationSurfacesRequiredAndMaxLengthErrors(): void
    {
        $form = (new ResourceForm(new TestArticle(), 'a.php?op=save', 'articleid'))
            ->hide('created_at', 'updated_at', 'created_by')
            ->required('title');   // 'status' auto-gets MaxLength(20) from its initVar length

        // Invalid: empty required title, over-long status.
        $result = $form->validate(['title' => '', 'status' => str_repeat('x', 25)]);
        self::assertTrue($result->failed());
        self::assertNotEmpty($result->getViolationsFor('title'), 'required title');
        self::assertNotEmpty($result->getViolationsFor('status'), 'status exceeds maxlength 20');

        // Errors surface into the view-model, keyed by field, for re-render.
        $view = $form->view($result);
        self::assertArrayHasKey('title', $view['errors']);
        self::assertNotEmpty($view['errors']['title']);

        // Valid submission passes and carries no errors.
        $ok = $form->validate(['title' => 'Hello', 'status' => 'draft']);
        self::assertTrue($ok->passed());
        self::assertSame([], $form->view($ok)['errors']);
    }
}
