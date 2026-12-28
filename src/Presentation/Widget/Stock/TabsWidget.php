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
#[Widget(name: 'xmf:tabs', title: 'Tabs', category: 'ui', description: 'Tabbed content panels')]
#[WidgetVariant(name: 'default', template: 'widget/tabs/default.tpl')]
class TabsWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Tab 1 Title')]
    protected string $tab1Title = '';

    #[Prop(type: 'text', default: '', label: 'Tab 1 Content')]
    protected string $tab1Content = '';

    #[Prop(type: 'string', default: '', label: 'Tab 2 Title')]
    protected string $tab2Title = '';

    #[Prop(type: 'text', default: '', label: 'Tab 2 Content')]
    protected string $tab2Content = '';

    #[Prop(type: 'string', default: '', label: 'Tab 3 Title')]
    protected string $tab3Title = '';

    #[Prop(type: 'text', default: '', label: 'Tab 3 Content')]
    protected string $tab3Content = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $items = $this->resolvedProps['items'] ?? [];
        if ($items === []) {
            $items = $this->assembleItems();
        }

        return ['items' => $items];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        if ($items === []) {
            return '';
        }

        $uid = 'xmf-tabs-' . substr(md5(uniqid('', true)), 0, 8);

        $html = '<div class="xmf-tabs" id="' . $uid . '" style="font-family:system-ui,-apple-system,sans-serif;background:#fff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden;margin:1rem 0;">';

        // Tab navigation
        $html .= '<div class="xmf-tabs__nav" style="display:flex;border-bottom:2px solid #e2e8f0;background:#f8fafc;overflow-x:auto;">';
        foreach ($items as $i => $item) {
            $item  = (array) $item;
            $title = htmlspecialchars(self::str($item['title'] ?? ''), ENT_QUOTES);
            $isActive = ($i === 0);
            $activeBorder = $isActive ? 'border-bottom:2px solid #2563eb;margin-bottom:-2px;color:#2563eb;' : 'border-bottom:2px solid transparent;margin-bottom:-2px;color:#64748b;';
            $activeWeight = $isActive ? 'font-weight:600;' : 'font-weight:500;';
            $html .= '<button class="xmf-tabs__tab" data-tab-index="' . $i . '" style="padding:0.875rem 1.5rem;font-size:0.875rem;background:none;border:none;cursor:pointer;white-space:nowrap;' . $activeBorder . $activeWeight . 'font-family:inherit;">' . $title . '</button>';
        }
        $html .= '</div>';

        // Tab panels — content is NOT escaped (it contains user-provided HTML)
        foreach ($items as $i => $item) {
            $item    = (array) $item;
            $content = self::str($item['content'] ?? '');
            $display = ($i === 0) ? 'display:block;' : 'display:none;';
            $html .= '<div class="xmf-tabs__panel" data-panel-index="' . $i . '" style="padding:1.5rem 2rem;line-height:1.7;color:#334155;font-size:0.95rem;' . $display . '">' . $content . '</div>';
        }

        // Inline script for tab switching
        $html .= '<script>'
            . '(function(){'
            . 'var w=document.getElementById("' . $uid . '");'
            . 'if(!w)return;'
            . 'w.addEventListener("click",function(e){'
            . 'var b=e.target.closest("[data-tab-index]");'
            . 'if(!b)return;'
            . 'var idx=b.getAttribute("data-tab-index");'
            . 'w.querySelectorAll("[data-tab-index]").forEach(function(t){'
            . 't.style.borderBottomColor="transparent";t.style.color="#64748b";t.style.fontWeight="500";'
            . '});'
            . 'b.style.borderBottomColor="#2563eb";b.style.color="#2563eb";b.style.fontWeight="600";'
            . 'w.querySelectorAll("[data-panel-index]").forEach(function(p){'
            . 'p.style.display=p.getAttribute("data-panel-index")===idx?"block":"none";'
            . '});'
            . '});'
            . '})()'
            . '</script>';

        $html .= '</div>';

        return $html;
    }

    /** @return list<array{title: string, content: string, active: bool}> */
    private function assembleItems(): array
    {
        $items = [];
        $specs = [
            [$this->tab1Title, $this->tab1Content],
            [$this->tab2Title, $this->tab2Content],
            [$this->tab3Title, $this->tab3Content],
        ];
        foreach ($specs as $index => [$title, $content]) {
            if ($title !== '') {
                $items[] = ['title' => $title, 'content' => $content, 'active' => $index === 0];
            }
        }

        return $items;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
