<?php

declare(strict_types=1);

namespace Xmf\Presentation;

enum ActionVariant: string
{
    case Default = 'default';
    case Primary = 'primary';
    case Secondary = 'secondary';
    case Success = 'success';
    case Danger = 'danger';
    case Warning = 'warning';
    case Info = 'info';
}
