<?php

declare(strict_types=1);

namespace Xmf\ImportExport;

/** Spreadsheet formula handling for CSV exports. */
enum CsvFormulaPolicy
{
    case Preserve;
    case Escape;
}
