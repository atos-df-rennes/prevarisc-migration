<?php

declare(strict_types=1);

namespace App\Enum\Platau;

enum EtatConsultation: int
{
    case VERSEE = 1;
    case REFUSEE = 2;
    case PRISE_EN_COMPTE = 3;
    case TRAITEE = 6;
}
