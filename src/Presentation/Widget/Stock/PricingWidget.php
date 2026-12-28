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
    name: 'xmf:pricing',
    title: 'Pricing Table',
    category: 'marketing',
    description: 'Pricing plans comparison with features and CTA buttons',
)]
#[WidgetVariant(name: '3-tier', template: 'widget/pricing/3-tier.tpl')]
#[WidgetVariant(name: 'cards', template: 'widget/pricing/cards.tpl')]
#[WidgetVariant(name: 'cards-3', template: 'widget/pricing/cards-3.tpl')]
#[WidgetVariant(name: 'three-tier', template: 'widget/pricing/three-tier.tpl')]
class PricingWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Section Title')]
    protected string $title = '';

    #[Prop(type: 'string', default: '', label: 'Section Subtitle')]
    protected string $subtitle = '';

    #[Prop(type: 'string', default: '', label: 'Plan 1 Name')]
    protected string $plan1Name = '';

    #[Prop(type: 'string', default: '', label: 'Plan 1 Price')]
    protected string $plan1Price = '';

    #[Prop(type: 'bool', default: false, label: 'Plan 1 Featured')]
    protected bool $plan1Featured = false;

    #[Prop(type: 'string', default: '', label: 'Plan 2 Name')]
    protected string $plan2Name = '';

    #[Prop(type: 'string', default: '', label: 'Plan 2 Price')]
    protected string $plan2Price = '';

    #[Prop(type: 'bool', default: false, label: 'Plan 2 Featured')]
    protected bool $plan2Featured = false;

    #[Prop(type: 'string', default: '', label: 'Plan 3 Name')]
    protected string $plan3Name = '';

    #[Prop(type: 'string', default: '', label: 'Plan 3 Price')]
    protected string $plan3Price = '';

    #[Prop(type: 'bool', default: false, label: 'Plan 3 Featured')]
    protected bool $plan3Featured = false;

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $plans = $this->resolvedProps['plans'] ?? [];
        if ($plans === []) {
            $plans = $this->assemblePlans();
        }

        return [
            'title'    => $this->title,
            'subtitle' => $this->subtitle,
            'plans'    => $plans,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $title    = htmlspecialchars(self::str($data['title'] ?? ''), ENT_QUOTES);
        $subtitle = htmlspecialchars(self::str($data['subtitle'] ?? ''), ENT_QUOTES);
        $plans    = is_array($data['plans'] ?? null) ? $data['plans'] : [];

        $html = '<div class="xmf-pricing" style="text-align:center;padding:4rem 2rem;font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;">';

        // Section header
        if ($title !== '' || $subtitle !== '') {
            $html .= '<div style="max-width:640px;margin:0 auto 3rem;">';
            if ($title !== '') {
                $html .= '<h2 class="xmf-pricing__heading" style="margin:0 0 0.75rem;font-size:2rem;font-weight:800;color:#0f172a;letter-spacing:-0.025em;">' . $title . '</h2>';
            }
            if ($subtitle !== '') {
                $html .= '<p style="font-size:1.05rem;color:#64748b;margin:0;line-height:1.6;">' . $subtitle . '</p>';
            }
            $html .= '</div>';
        }

        $html .= '<div class="xmf-pricing__plans" style="display:flex;gap:1.5rem;justify-content:center;flex-wrap:wrap;align-items:stretch;">';
        foreach ($plans as $plan) {
            $plan = (array) $plan;
            $name  = htmlspecialchars(self::str($plan['name'] ?? ''), ENT_QUOTES);
            $price = htmlspecialchars(self::str($plan['price'] ?? ''), ENT_QUOTES);
            $isHl  = !empty($plan['highlighted']);
            $hl    = $isHl ? ' xmf-pricing__plan--highlighted' : '';

            $border    = $isHl ? 'border:2px solid #2563eb;' : 'border:1px solid #e2e8f0;';
            $shadow    = $isHl ? 'box-shadow:0 8px 30px rgba(37,99,235,0.18);' : 'box-shadow:0 1px 3px rgba(0,0,0,0.06);';
            $transform = $isHl ? 'transform:scale(1.05);' : '';
            $bgCard    = $isHl ? 'background:#fff;' : 'background:#fff;';

            $html .= '<div class="xmf-pricing__plan' . $hl . '" style="' . $border . $shadow . $transform . $bgCard . 'border-radius:16px;padding:2.5rem 2rem;width:280px;max-width:320px;flex:1;display:flex;flex-direction:column;align-items:center;position:relative;">';

            // Featured badge
            if ($isHl) {
                $html .= '<div style="position:absolute;top:-14px;left:50%;transform:translateX(-50%);background:#2563eb;color:#fff;font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;padding:0.35rem 1rem;border-radius:50px;">Popular</div>';
            }

            $html .= '<h3 class="xmf-pricing__name" style="margin:0 0 1rem;font-size:0.85rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#64748b;">' . $name . '</h3>';
            $html .= '<div class="xmf-pricing__price" style="font-size:3rem;font-weight:800;color:#0f172a;line-height:1;margin-bottom:1.5rem;">' . $price . '</div>';

            // Placeholder CTA
            $btnBg    = $isHl ? '#2563eb' : '#f1f5f9';
            $btnColor = $isHl ? '#fff' : '#0f172a';
            $html .= '<div style="margin-top:auto;padding-top:1rem;width:100%;">';
            $html .= '<span style="display:block;padding:0.75rem 1.5rem;background:' . $btnBg . ';color:' . $btnColor . ';font-size:0.875rem;font-weight:600;border-radius:8px;text-align:center;">Get Started</span>';
            $html .= '</div>';

            $html .= '</div>';
        }
        $html .= '</div></div>';

        return $html;
    }

    /** @return list<array{name: string, price: string, highlighted: bool}> */
    private function assemblePlans(): array
    {
        $plans = [];
        $specs = [
            [$this->plan1Name, $this->plan1Price, $this->plan1Featured],
            [$this->plan2Name, $this->plan2Price, $this->plan2Featured],
            [$this->plan3Name, $this->plan3Price, $this->plan3Featured],
        ];
        foreach ($specs as [$name, $price, $featured]) {
            if ($name !== '') {
                $plans[] = ['name' => $name, 'price' => $price, 'highlighted' => $featured];
            }
        }

        return $plans;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
