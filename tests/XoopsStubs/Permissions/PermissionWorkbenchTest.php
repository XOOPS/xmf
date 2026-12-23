<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\CapabilityDefinition;
use Xmf\Permissions\PermissionSection;
use Xmf\Permissions\PermissionWorkbench;
use Xmf\Permissions\PermissionWorkbenchRenderer;

require_once __DIR__ . '/InMemoryGroupPermissionGateway.php';

final class PermissionWorkbenchTest extends TestCase
{
    private InMemoryGroupPermissionGateway $gateway;
    private PermissionWorkbench $workbench;

    /** @var list<PermissionSection> */
    private array $sections;

    protected function setUp(): void
    {
        $this->gateway = new InMemoryGroupPermissionGateway();
        $members = new class {
            /** @return array<int, string> */
            public function getGroupList(): array
            {
                return [1 => 'Webmasters', 2 => 'Registered Users', 3 => 'Anonymous Users'];
            }
        };
        $this->workbench = new PermissionWorkbench($this->gateway, $members, [1]);
        $this->sections = [
            new PermissionSection(
                'categories',
                'Categories',
                [new CapabilityDefinition('category_read', 'Read'), new CapabilityDefinition('item_submit', 'Submit')],
                [10 => 'News', 11 => 'Sport'],
                '',
                [11 => 1],
            ),
            new PermissionSection('global', 'Global', [new CapabilityDefinition('global', 'Global')], [1 => 'Search', 2 => 'Rate']),
        ];
    }

    /**
     * @param array<string, array<string, array<int, array<int, string>>>> $ticked
     * @return array<string, mixed>
     */
    private function post(array $ticked, ?array $cells = null): array
    {
        return [
            PermissionWorkbench::FIELD => $ticked,
            PermissionWorkbench::FIELD_CELLS => $cells ?? [
                'categories' => 'category_read|10,category_read|11,item_submit|10,item_submit|11',
                'global' => 'global|1,global|2',
            ],
        ];
    }

    public function testTreeListsChildrenUnderParentsAndOrphansAndLoopsAtTheTop(): void
    {
        [$items, $depths] = PermissionSection::tree([
            5 => [9, 'Orphan'],
            1 => [0, 'News'],
            2 => [1, 'Sport'],
            3 => [2, 'Football'],
            4 => [0, 'Blog'],
            6 => [5, 'Orphan child'],
            7 => [8, 'Loop A'],
            8 => [7, 'Loop B'],
        ]);

        self::assertSame([1 => 'News', 2 => 'Sport', 3 => 'Football', 4 => 'Blog', 5 => 'Orphan', 6 => 'Orphan child', 7 => 'Loop A', 8 => 'Loop B'], $items);
        self::assertSame([1 => 0, 2 => 1, 3 => 2, 4 => 0, 5 => 0, 6 => 1, 7 => 0, 8 => 1], $depths);
    }

    public function testStateReadsEveryCellAndAlwaysIncludesWebmasters(): void
    {
        $this->gateway->grant(7, 'category_read', 10, 2, 3);
        $this->gateway->grant(7, 'global', 1, 3);

        $state = $this->workbench->state(7, $this->sections);

        self::assertSame([2, 3, 1], $state['categories']['category_read'][10]);
        self::assertSame([1], $state['categories']['item_submit'][11]);
        self::assertSame([3, 1], $state['global']['global'][1]);
    }

    public function testSaveWritesEverySectionInOneCallAndCountsChangedCells(): void
    {
        $this->gateway->grant(7, 'category_read', 10, 1, 2);
        $this->gateway->grant(7, 'global', 1, 1, 3);

        $changed = $this->workbench->save(7, $this->sections, $this->post([
            'categories' => [
                'category_read' => [10 => [2 => '1'], 11 => [2 => '1', 3 => '1']],
                'item_submit' => [10 => [2 => '1']],
            ],
            'global' => ['global' => [1 => [3 => '1'], 2 => [2 => '1']]],
        ]));

        self::assertSame(3, $changed, 'read/11, submit/10 and global/2 changed; read/10 and global/1 unchanged');
        self::assertSame([1, 2, 3], $this->gateway->groupIds('category_read', 11, 7));
        self::assertSame([1, 2], $this->gateway->groupIds('item_submit', 10, 7));
        self::assertSame([], $this->gateway->groupIds('item_submit', 11, 7), 'nothing ticked and nothing stored: left alone');
        self::assertSame([1, 2], $this->gateway->groupIds('global', 2, 7));
    }

    public function testSavingTheUnchangedStateWritesNothing(): void
    {
        $this->gateway->grant(7, 'global', 1, 1, 3);
        $before = $this->gateway->rows;

        $changed = $this->workbench->save(7, [$this->sections[1]], $this->post(
            ['global' => ['global' => [1 => [3 => '1']]]],
            ['global' => 'global|1,global|2'],
        ));

        self::assertSame(0, $changed, 'webmasters are implicit, so a cell holding only them is not rewritten');
        self::assertSame($before, $this->gateway->rows);
    }

    public function testOnlyShownCellsAreWrittenAndForeignInputIsIgnored(): void
    {
        $this->gateway->grant(7, 'category_read', 11, 1, 2, 3);

        $this->workbench->save(7, $this->sections, $this->post(
            ['categories' => ['category_read' => [10 => [2 => '1', 99 => '1'], 12 => [2 => '1']], 'unknown' => [10 => [2 => '1']]]],
            ['categories' => 'category_read|10,category_read|12,unknown|10,broken'],
        ));

        self::assertSame([1, 2], $this->gateway->groupIds('category_read', 10, 7), 'group 99 does not exist');
        self::assertSame([1, 2, 3], $this->gateway->groupIds('category_read', 11, 7), 'not shown, so untouched');
        self::assertSame([], $this->gateway->groupIds('category_read', 12, 7), 'item 12 is not in the section');
        self::assertSame([], $this->gateway->groupIds('unknown', 10, 7));
    }

    public function testAnExcludedGroupIsNeverGrantedAndLosesAnOldRight(): void
    {
        $sections = [new PermissionSection(
            'tools',
            'Tools',
            [new CapabilityDefinition('tool_edit', 'Edit')],
            [1 => 'Editor', 2 => 'Export'],
            excludedGroups: [3],
        )];
        $this->gateway->grant(7, 'tool_edit', 1, 1, 3);

        $html = (new PermissionWorkbenchRenderer())->render($sections, $this->workbench->state(7, $sections), $this->workbench->groups(), [1]);
        self::assertStringNotContainsString('name="xmf_perm[tools][tool_edit][1][3]"', $html);
        self::assertStringContainsString('name="xmf_perm[tools][tool_edit][1][2]"', $html);
        self::assertStringNotContainsString('<option value="3"', $html);

        $changed = $this->workbench->save(7, $sections, [
            PermissionWorkbench::FIELD => ['tools' => ['tool_edit' => [1 => [3 => '1'], 2 => [2 => '1', 3 => '1']]]],
            PermissionWorkbench::FIELD_CELLS => ['tools' => 'tool_edit|1,tool_edit|2'],
        ]);

        self::assertSame(2, $changed);
        self::assertSame([1 => [1], 2 => [1, 2]], array_map(
            static function (array $ids): array {
                sort($ids);

                return $ids;
            },
            $this->gateway->rightsByItem('tool_edit', 7),
        ));
    }

    public function testUnpacksTheTicksOfTheScript(): void
    {
        self::assertSame(
            ['categories' => ['category_read' => [10 => [2 => '1', 3 => '1']]], 'global' => ['global' => [1 => [2 => '1']]]],
            PermissionWorkbench::unpack('categories|category_read|10|2,categories|category_read|10|3,global|global|1|2,broken|x'),
        );
        self::assertSame([], PermissionWorkbench::unpack(''));
    }

    public function testInvalidModuleIsRefused(): void
    {
        self::assertFalse($this->workbench->save(0, $this->sections, $this->post([])));
    }

    public function testSectionValidation(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PermissionSection('Bad Key', 'x', [new CapabilityDefinition('a', 'A')], []); // NOSONAR the constructor is under test
    }

    public function testSectionNeedsACapability(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PermissionSection('empty', 'x', [], [1 => 'a']); // NOSONAR the constructor is under test
    }

    public function testRendererOutput(): void
    {
        $this->gateway->grant(7, 'category_read', 10, 2);
        $renderer = new PermissionWorkbenchRenderer(['save' => 'Alles speichern']);
        $groups = $this->workbench->groups();

        $html = $renderer->render($this->sections, $this->workbench->state(7, $this->sections), $groups, [1], 'publisher');
        $again = $renderer->render([$this->sections[1]], [], $groups, [1]);

        self::assertStringContainsString('name="xmf_perm_cells[categories]" value="category_read|10,category_read|11,item_submit|10,item_submit|11"', $html);
        self::assertStringContainsString('name="xmf_perm[categories][category_read][10][2]" value="1" data-g="2" data-i="10" data-item="10" aria-label="News — Registered Users" checked', $html);
        self::assertStringContainsString('name="xmf_perm[categories][category_read][10][3]" value="1" data-g="3" data-i="10" data-item="10" aria-label="News — Anonymous Users">', $html);
        self::assertStringNotContainsString('name="xmf_perm[categories][category_read][10][1]"', $html, 'locked webmasters are not posted');
        self::assertStringContainsString('<button type="button" role="tab" class="xmfwb-tab" data-tab="item_submit" aria-selected="false">Submit</button>', $html);
        self::assertStringContainsString('data-panel="item_submit"><noscript>', $html, 'usable without scripts');
        self::assertStringContainsString('style="--xmfwb-depth:1" data-depth-mark', $html);
        self::assertStringContainsString('data-storage="publisher"', $html);
        self::assertStringContainsString('Alles speichern', $html);
        self::assertStringContainsString('<script>', $html);
        self::assertStringNotContainsString('<script>', $again, 'assets once per renderer');
        self::assertStringNotContainsString('role="tablist"', $again, 'no tabs for one capability');
    }

    public function testRendererEscapesLabels(): void
    {
        $section = new PermissionSection('x', 'T <b>', [new CapabilityDefinition('c', 'C "q"')], [1 => '<img src=x>']);
        $html = (new PermissionWorkbenchRenderer())->render([$section], [], [2 => 'G&G'], []);

        self::assertStringNotContainsString('<img src=x>', $html);
        self::assertStringNotContainsString('T <b>', $html);
        self::assertStringContainsString('G&amp;G', $html);
    }
}
