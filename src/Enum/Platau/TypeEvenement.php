<?php

declare(strict_types=1);

namespace App\Enum\Platau;

enum TypeEvenement: int
{
    case PIECE_COMPLEMENTAIRE = 15;
    case PIECE_MODIFICATIVE = 17;
    case CONSULTATION_VERSEE = 19;
    case PIECE_INITIALE = 71;
    case DOCUMENT_SUCCES = 84;
    case DOCUMENT_ECHEC = 85;
}
