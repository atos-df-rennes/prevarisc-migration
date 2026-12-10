<?php

declare(strict_types=1);

namespace App\Enum;

enum ModeSelectionTypesActivites: string
{
    case Tous = 'tous';
    case Inclusion = 'inclusion';
    case Exclusion = 'exclusion';
}
