<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Action;
use Xmf\Presentation\ActionVariant;

final class ActionTest extends TestCase
{
    public function testSemanticFactoriesCarryIntentNotFrameworkClasses(): void
    {
        $edit = Action::edit('post.php?op=edit&id={id}');
        self::assertSame('edit', $edit->name);
        self::assertSame(ActionVariant::Primary, $edit->variant);
        self::assertSame('edit', $edit->icon);
        self::assertNull($edit->confirm);

        $delete = Action::delete('post.php?op=delete&id={id}', 'Remove', 'Remove it?');
        self::assertSame(ActionVariant::Danger, $delete->variant);
        self::assertSame(['Remove', 'Remove it?'], [$delete->label, $delete->confirm]);
        self::assertNull(Action::delete('p.php')->confirm, 'A question needs a text in the language of the site.');

        self::assertSame(ActionVariant::Info, Action::view('p.php')->variant);
        self::assertSame(ActionVariant::Success, Action::publish('p.php')->variant);
        self::assertSame(ActionVariant::Secondary, Action::archive('p.php')->variant);
        self::assertSame('p.php?id={id}', Action::view('p.php?id={id}')->toArray()['url']);
    }

    public function testRenderUrlInterpolatesPlaceholders(): void
    {
        $action = Action::custom('open', 'Open', 'post.php?op=edit&id={id}');

        self::assertSame('post.php?op=edit&id=42', $action->renderUrl(42));
        self::assertSame('post.php?op=edit&id=abc', $action->renderUrl('abc'));
        self::assertSame('post.php?op=edit&id=7', $action->renderUrl(['id' => 7]));
    }

    public function testFluentModifiersAreImmutable(): void
    {
        $base = Action::custom('feature', 'Feature', 'p.php?id={id}');
        $modified = $base->variant(ActionVariant::Warning)->icon('star')->confirm('Feature this?');

        self::assertSame(ActionVariant::Default, $base->variant, 'Original is unchanged.');
        self::assertSame(ActionVariant::Warning, $modified->variant);
        self::assertSame('star', $modified->icon);
        self::assertSame('Feature this?', $modified->confirm);
    }

    public function testToArrayIsACssAgnosticViewModel(): void
    {
        $view = Action::delete('p.php?op=del&id={id}')->toArray(['id' => 5]);

        self::assertSame('danger', $view['variant']);
        self::assertSame('p.php?op=del&id=5', $view['url']);
        self::assertArrayNotHasKey('cssClass', $view);
        self::assertArrayNotHasKey('html', $view);
        self::assertStringNotContainsString('btn', json_encode($view, JSON_THROW_ON_ERROR));
    }

    public function testVisibilityCondition(): void
    {
        $action = Action::edit('p.php?id={id}')->when(static fn(array $r): bool => (int) $r['id'] > 5);

        self::assertFalse($action->isVisible(['id' => 1]));
        self::assertTrue($action->isVisible(['id' => 9]));
    }
}
