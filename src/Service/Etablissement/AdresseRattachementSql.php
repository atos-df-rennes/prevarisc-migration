<?php

namespace App\Service\Etablissement;

use App\Constant\GenreEtablissement;

final class AdresseRattachementSql
{
    public static function expression(string $etablissement, string $informations): string
    {
        return "CASE
            WHEN $informations.ID_GENRE = ".GenreEtablissement::CELLULE." THEN COALESCE(
                (SELECT adresse_propre.ID_ETABLISSEMENT FROM etablissementadresse adresse_propre
                 WHERE adresse_propre.ID_ETABLISSEMENT = $etablissement.ID_ETABLISSEMENT LIMIT 1),
                (SELECT lien_parent.ID_ETABLISSEMENT FROM etablissementlie lien_parent
                 WHERE lien_parent.ID_FILS_ETABLISSEMENT = $etablissement.ID_ETABLISSEMENT
                 ORDER BY lien_parent.ID_ETABLISSEMENT LIMIT 1)
            )
            WHEN $informations.ID_GENRE = ".GenreEtablissement::SITE." THEN (
                SELECT lien_enfant.ID_FILS_ETABLISSEMENT
                FROM etablissementlie lien_enfant
                INNER JOIN etablissementinformationsactuel info_enfant
                    ON info_enfant.ID_ETABLISSEMENT = lien_enfant.ID_FILS_ETABLISSEMENT
                WHERE lien_enfant.ID_ETABLISSEMENT = $etablissement.ID_ETABLISSEMENT
                ORDER BY (COALESCE(info_enfant.EFFECTIFPUBLIC_ETABLISSEMENTINFORMATIONS, 0)
                    + COALESCE(info_enfant.EFFECTIFPERSONNEL_ETABLISSEMENTINFORMATIONS, 0)) DESC,
                    lien_enfant.ID_FILS_ETABLISSEMENT ASC
                LIMIT 1
            )
            ELSE $etablissement.ID_ETABLISSEMENT
        END";
    }
}
