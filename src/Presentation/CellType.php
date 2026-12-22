<?php

declare(strict_types=1);

namespace Xmf\Presentation;

/** Semantic cell type; renderers, not XMF, choose HTML and CSS. */
enum CellType: string
{
    case Text = 'text';
    case Link = 'link';
    case Status = 'status';
}
