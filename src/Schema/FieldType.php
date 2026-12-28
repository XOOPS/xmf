<?php

declare(strict_types=1);

namespace Xmf\Schema;

enum FieldType: string
{
    case Integer = 'integer';
    case Number = 'number';
    case Boolean = 'boolean';
    case String = 'string';
    case Text = 'text';
    case DateTime = 'datetime';
    case Json = 'json';
    case Binary = 'binary';
}
