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
use Xmf\Presentation\Widget\Attribute\WidgetAsset;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\RenderableWidgetInterface;

/** @tier extended */
#[Widget(
    name: 'xmf:rating',
    title: 'Rating',
    category: 'interaction',
    description: 'Universal rating widget with multiple display styles',
    api: true,
)]
#[WidgetVariant(name: 'thumbs', template: 'widget/rating/thumbs.tpl', defaultProps: ['style' => 'thumbs'])]
#[WidgetVariant(name: 'reactions', template: 'widget/rating/reactions.tpl', defaultProps: ['style' => 'reactions'])]
#[WidgetVariant(name: 'stars', template: 'widget/rating/stars.tpl', defaultProps: ['style' => 'stars'])]
#[WidgetVariant(name: 'numeric5', template: 'widget/rating/numeric5.tpl', defaultProps: ['style' => 'numeric5'])]
#[WidgetVariant(name: 'numeric10', template: 'widget/rating/numeric10.tpl', defaultProps: ['style' => 'numeric10'])]
#[WidgetAsset(css: 'widgets/rating.css')]
#[WidgetAsset(js: 'widgets/rating.js', position: 'footer')]
class RatingWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Module name')]
    protected string $module = '';

    #[Prop(type: 'string', default: '', label: 'Entity type')]
    protected string $entityType = '';

    #[Prop(type: 'int', default: 0, label: 'Entity ID')]
    protected int $entityId = 0;

    #[Prop(type: 'bool', default: false, label: 'Allow anonymous ratings')]
    protected bool $allowAnonymous = false;

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return [
            'module'         => $this->module,
            'entityType'     => $this->entityType,
            'entityId'       => $this->entityId,
            'allowAnonymous' => $this->allowAnonymous,
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $module     = htmlspecialchars(self::str($data['module'] ?? ''), ENT_QUOTES);
        $entityType = htmlspecialchars(self::str($data['entityType'] ?? ''), ENT_QUOTES);
        $rawId      = $data['entityId'] ?? 0;
        $entityId   = is_numeric($rawId) ? (int) $rawId : 0;
        $allowAnon  = (bool) ($data['allowAnonymous'] ?? false);

        // Render full interactive thumbs UI (default style)
        // JS will fetch aggregate counts on page load and update the [data-count] elements
        return '<div class="xmf-rating xmf-rating--thumbs"'
            . ' data-module="' . $module . '"'
            . ' data-entity-type="' . $entityType . '"'
            . ' data-entity-id="' . $entityId . '"'
            . ' data-allow-anonymous="' . ($allowAnon ? '1' : '0') . '"'
            . '>'
            . '<span class="xmf-rating__thumb xmf-rating__thumb--up" data-action="rate" data-value="+1" title="Thumbs up">'
            . '<span class="xmf-rating__thumb-icon xmf-rating__thumb-icon--up"></span> '
            . '<span class="xmf-rating__count" data-count="+1">0</span>'
            . '</span>'
            . ' '
            . '<span class="xmf-rating__thumb xmf-rating__thumb--down" data-action="rate" data-value="-1" title="Thumbs down">'
            . '<span class="xmf-rating__thumb-icon xmf-rating__thumb-icon--down"></span> '
            . '<span class="xmf-rating__count" data-count="-1">0</span>'
            . '</span>'
            . ' <span class="xmf-rating__total"></span>'
            . '</div>';
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
