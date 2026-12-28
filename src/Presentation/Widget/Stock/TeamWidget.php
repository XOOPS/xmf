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

namespace Xmf\Presentation\Widget\Stock;

use Xmf\Presentation\Widget\AbstractWidget;
use Xmf\Presentation\Widget\Attribute\Prop;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\RenderableWidgetInterface;

/** @tier extended */
#[Widget(
    name: 'xmf:team',
    title: 'Team Members',
    category: 'social',
    description: 'Display team member cards with photo, name, role, and social links',
)]
#[WidgetVariant(name: 'grid', template: 'widget/team/grid.tpl')]
#[WidgetVariant(name: 'member-grid', template: 'widget/team/member-grid.tpl')]
#[WidgetVariant(name: 'team-3', template: 'widget/team/team-3.tpl')]
#[WidgetVariant(name: 'team-grid-3', template: 'widget/team/team-grid-3.tpl')]
class TeamWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Section Title')]
    protected string $title = '';

    #[Prop(type: 'string', default: '', label: 'Section Subtitle')]
    protected string $subtitle = '';

    #[Prop(type: 'string', default: '', label: 'Member 1 Name')]
    protected string $member1Name = '';

    #[Prop(type: 'string', default: '', label: 'Member 1 Role')]
    protected string $member1Role = '';

    #[Prop(type: 'string', default: '', label: 'Member 1 Image URL')]
    protected string $member1Image = '';

    #[Prop(type: 'string', default: '', label: 'Member 2 Name')]
    protected string $member2Name = '';

    #[Prop(type: 'string', default: '', label: 'Member 2 Role')]
    protected string $member2Role = '';

    #[Prop(type: 'string', default: '', label: 'Member 2 Image URL')]
    protected string $member2Image = '';

    #[Prop(type: 'string', default: '', label: 'Member 3 Name')]
    protected string $member3Name = '';

    #[Prop(type: 'string', default: '', label: 'Member 3 Role')]
    protected string $member3Role = '';

    #[Prop(type: 'string', default: '', label: 'Member 3 Image URL')]
    protected string $member3Image = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $members = $this->resolvedProps['members'] ?? [];
        if ($members === []) {
            $members = $this->assembleMembers();
        }

        return [
            'title'    => $this->title,
            'subtitle' => $this->subtitle,
            'members'  => $members,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $title    = htmlspecialchars(self::str($data['title'] ?? ''), ENT_QUOTES);
        $subtitle = htmlspecialchars(self::str($data['subtitle'] ?? ''), ENT_QUOTES);
        $members  = is_array($data['members'] ?? null) ? $data['members'] : [];

        $html = '<div class="xmf-team" style="padding:4rem 2rem;font-family:system-ui,-apple-system,sans-serif;background:#fff;">';

        // Section header
        if ($title !== '' || $subtitle !== '') {
            $html .= '<div style="text-align:center;max-width:640px;margin:0 auto 3rem;">';
            if ($title !== '') {
                $html .= '<h2 class="xmf-team__heading" style="font-size:2rem;font-weight:800;color:#0f172a;margin:0 0 0.75rem;letter-spacing:-0.025em;">' . $title . '</h2>';
            }
            if ($subtitle !== '') {
                $html .= '<p style="font-size:1.05rem;color:#64748b;margin:0;line-height:1.6;">' . $subtitle . '</p>';
            }
            $html .= '</div>';
        }

        // Member grid
        $html .= '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:2.5rem;max-width:900px;margin:0 auto;">';
        foreach ($members as $m) {
            $m = (array) $m;
            $name  = htmlspecialchars(self::str($m['name'] ?? ''), ENT_QUOTES);
            $role  = htmlspecialchars(self::str($m['role'] ?? ''), ENT_QUOTES);
            $image = htmlspecialchars(self::str($m['image'] ?? ''), ENT_QUOTES);
            $initial = mb_strtoupper(mb_substr(self::str($m['name'] ?? ''), 0, 1));

            $html .= '<div class="xmf-team__member" style="text-align:center;">';

            if ($image !== '') {
                $html .= '<img src="' . $image . '" alt="' . $name . '" class="xmf-team__image" style="width:120px;height:120px;border-radius:50%;object-fit:cover;margin:0 auto 1rem;display:block;border:3px solid #e2e8f0;">';
            } else {
                $html .= '<div style="width:120px;height:120px;border-radius:50%;background:#e2e8f0;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:2.5rem;font-weight:700;color:#64748b;">' . htmlspecialchars($initial, ENT_QUOTES) . '</div>';
            }

            $html .= '<h3 class="xmf-team__name" style="font-size:1.1rem;font-weight:700;color:#0f172a;margin:0 0 0.25rem;">' . $name . '</h3>';
            if ($role !== '') {
                $html .= '<p class="xmf-team__role" style="font-size:0.875rem;color:#64748b;margin:0;">' . $role . '</p>';
            }
            $html .= '</div>';
        }
        $html .= '</div></div>';

        return $html;
    }

    /** @return list<array{name: string, role: string, image: string}> */
    private function assembleMembers(): array
    {
        $members = [];
        $specs = [
            [$this->member1Name, $this->member1Role, $this->member1Image],
            [$this->member2Name, $this->member2Role, $this->member2Image],
            [$this->member3Name, $this->member3Role, $this->member3Image],
        ];
        foreach ($specs as [$name, $role, $image]) {
            if ($name !== '') {
                $members[] = ['name' => $name, 'role' => $role, 'image' => $image];
            }
        }

        return $members;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
