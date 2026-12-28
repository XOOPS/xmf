<?php

declare(strict_types=1);

namespace Xmf\Api;

enum AuthMode: string
{
    case Public = 'public';
    case Optional = 'optional';
    case Required = 'required';
}
