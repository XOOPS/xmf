<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\TestCase;
use Xmf\Container\Container;
use Xmf\Presentation\Widget\Choice\Choice;
use Xmf\Presentation\Widget\Choice\ChoiceProviderInterface;
use Xmf\Presentation\Widget\Choice\ChoiceQuery;
use Xmf\Presentation\Widget\PropDefinition;
use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\Stock\ContentWidget;
use Xmf\Presentation\Widget\TemplateResolver;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetRegistry;
use Xmf\Presentation\Widget\WidgetRenderer;

final class WidgetChoicesTest extends TestCase
{
    public function testTheRegistryGivesTheClassOfAField(): void
    {
        $registry = new WidgetRegistry(Container::getInstance());
        $registry->register(new WidgetDefinition(
            name: 'sport:next',
            title: 'Next Match',
            category: 'sport',
            cacheTtl: null,
            template: null,
            description: '',
            class: null,
            manifestPath: null,
            dataProviderClass: null,
            schema: new PropSchema([
                'competition' => new PropDefinition('competition', 'int', choices: Competitions::class),
                'gone' => new PropDefinition('gone', 'int', choices: 'Vendor\Removed'),
                'wrong' => new PropDefinition('wrong', 'int', choices: \stdClass::class),
                'limit' => new PropDefinition('limit', 'int'),
            ]),
        ));
        $provider = $registry->choiceProvider('sport:next', 'competition');

        self::assertNotNull($provider);
        $query = new ChoiceQuery([2], 'english', 'soccer');
        self::assertSame(['Riverside Soccer League'], array_column($provider->choices($query), 'label'));
        self::assertNull($provider->choice('999', $query));
        foreach (['gone', 'wrong', 'limit', 'unknown'] as $field) {
            self::assertNull($registry->choiceProvider('sport:next', $field), $field);
        }
        self::assertNull($registry->choiceProvider('unknown', 'competition'));
    }

    public function testTheLimitStaysInItsBounds(): void
    {
        self::assertSame(ChoiceQuery::MAXIMUM, (new ChoiceQuery([], 'english', limit: 5000))->limit);
        self::assertSame(1, (new ChoiceQuery([], 'english', limit: 0))->limit);
    }

    public function testOnlyVariantsThatChangeSomethingAreUsable(): void
    {
        $registry = new WidgetRegistry(Container::getInstance());
        $registry->discoverClasses(dirname((string) (new \ReflectionClass(ContentWidget::class))->getFileName()));
        $without = new WidgetRenderer($registry, new TemplateResolver());
        $with = new WidgetRenderer($registry, new TemplateResolver(), templateEngine: static fn(): string => 'x');

        self::assertSame([], $without->usableVariants('xmf:content'));
        self::assertContains('thumbs', $without->usableVariants('xmf:rating'));
        self::assertContains('about', $with->usableVariants('xmf:content'));
        self::assertSame([], $with->usableVariants('unknown'));
    }
}

final class Competitions implements ChoiceProviderInterface
{
    private const array NAMES = ['1' => 'Riverside Soccer League', '2' => 'Riverside Swim Meet'];

    public function choices(ChoiceQuery $query): array
    {
        $choices = [];
        foreach (self::NAMES as $value => $name) {
            if ($query->search === '' || stripos($name, $query->search) !== false) {
                $choices[] = new Choice((string) $value, $name);
            }
        }

        return $choices;
    }

    public function choice(string $value, ChoiceQuery $query): ?Choice
    {
        return isset(self::NAMES[$value]) ? new Choice($value, self::NAMES[$value]) : null;
    }
}
