<?php

declare(strict_types=1);

namespace App\Enum\Platau;

enum NatureAvisRendu: int
{
    case FAVORABLE = 1;
    case FAVORABLE_AVEC_PRESCRIPTIONS = 2;
    case DEFAVORABLE = 3;
    case PAS_D_AVIS = 6;
}
