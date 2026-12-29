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
    name: 'xmf:alert',
    title: 'Alert',
    category: 'ui',
    description: 'Bootstrap-style alert notification',
)]
#[WidgetVariant(name: 'info', template: 'widget/alert/info.tpl')]
#[WidgetVariant(name: 'success', template: 'widget/alert/success.tpl')]
#[WidgetVariant(name: 'warning', template: 'widget/alert/warning.tpl')]
#[WidgetVariant(name: 'danger', template: 'widget/alert/danger.tpl')]
class AlertWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(
        type: 'select',
        default: 'info',
        options: ['info' => 'info', 'warning' => 'warning', 'danger' => 'danger', 'success' => 'success'],
        label: 'Alert type',
    )]
    protected string $type = 'info';

    #[Prop(type: 'string', default: '', label: 'Alert text')]
    protected string $text = '';

    #[Prop(type: 'bool', default: true, label: 'Dismissible')]
    protected bool $dismissible = true;

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return [
            'type'        => $this->type,
            'text'        => $this->text,
            'dismissible' => $this->dismissible,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $type        = htmlspecialchars(self::str($data['type'] ?? 'info'), ENT_QUOTES);
        $text        = htmlspecialchars(self::str($data['text'] ?? ''), ENT_QUOTES);
        $dismissible = (bool) ($data['dismissible'] ?? true);

        $colors = match ($type) {
            'success' => 'border-color:#198754;background:#d1e7dd;color:#0a3622;',
            'warning' => 'border-color:#ffc107;background:#fff3cd;color:#664d03;',
            'danger'  => 'border-color:#dc3545;background:#f8d7da;color:#58151c;',
            default   => 'border-color:#0dcaf0;background:#cff4fc;color:#055160;',
        };

        $dismissBtn = $dismissible
            ? ' <button type="button" class="xmf-alert__close" onclick="this.parentNode.remove()" style="float:right;border:none;background:none;font-size:1.2rem;cursor:pointer;color:inherit;" aria-label="Close">&times;</button>'
            : '';

        return '<div class="xmf-alert xmf-alert--' . $type . '" role="alert" style="padding:0.75rem 1rem;margin:1rem 0;border:1px solid;border-radius:4px;' . $colors . '">'
            . '<span class="xmf-alert__text">' . $text . '</span>'
            . $dismissBtn
            . '</div>';
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
