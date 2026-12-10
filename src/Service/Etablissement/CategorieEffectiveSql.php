<?php

namespace App\Service\Etablissement;

use App\Constant\GenreEtablissement;

final class CategorieEffectiveSql
{
    public static function expression(string $informations): string
    {
        return "CASE
            WHEN $informations.ID_GENRE = ".GenreEtablissement::CELLULE." AND EXISTS (
                SELECT 1 FROM etablissementlie categorie_lien
                INNER JOIN etablissement categorie_parent ON categorie_parent.ID_ETABLISSEMENT = categorie_lien.ID_ETABLISSEMENT
                WHERE categorie_lien.ID_FILS_ETABLISSEMENT = $informations.ID_ETABLISSEMENT
                  AND categorie_parent.DATESUPPRESSION_ETABLISSEMENT IS NULL
            ) THEN (
                SELECT categorie_info.ID_CATEGORIE
                FROM etablissementlie categorie_lien
                INNER JOIN etablissement categorie_parent ON categorie_parent.ID_ETABLISSEMENT = categorie_lien.ID_ETABLISSEMENT
                LEFT JOIN etablissementinformations categorie_info ON categorie_info.ID_ETABLISSEMENTINFORMATIONS = (
                    SELECT MAX(categorie_derniere.ID_ETABLISSEMENTINFORMATIONS)
                    FROM etablissementinformations categorie_derniere
                    WHERE categorie_derniere.ID_ETABLISSEMENT = categorie_parent.ID_ETABLISSEMENT
                )
                WHERE categorie_lien.ID_FILS_ETABLISSEMENT = $informations.ID_ETABLISSEMENT
                  AND categorie_parent.DATESUPPRESSION_ETABLISSEMENT IS NULL
                LIMIT 1
            )
            ELSE $informations.ID_CATEGORIE
        END";
    }
}
