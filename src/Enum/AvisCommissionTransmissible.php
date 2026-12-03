<?php

declare(strict_types=1);

namespace App\Enum;

use App\Constant\Avis;
use App\Enum\Platau\NatureAvisRendu;

enum AvisCommissionTransmissible: int
{
    case FAVORABLE = Avis::FAVORABLE;
    case DEFAVORABLE = Avis::DEFAVORABLE;
    case PAS_D_AVIS = 6;

    public function naturePlatau(bool $avecPrescriptions): NatureAvisRendu
    {
        return match ($this) {
            self::FAVORABLE => $avecPrescriptions ? NatureAvisRendu::FAVORABLE_AVEC_PRESCRIPTIONS : NatureAvisRendu::FAVORABLE,
            self::DEFAVORABLE => NatureAvisRendu::DEFAVORABLE,
            self::PAS_D_AVIS => NatureAvisRendu::PAS_D_AVIS,
        };
    }
}
