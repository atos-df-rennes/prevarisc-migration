<?php

namespace App\Service\Etablissement;

use App\Constant\GenreEtablissement;

final class AdresseRattachementSql
{
    public static function jointuresSiteCellule(string $etablissement, string $informations): string
    {
        return '
            LEFT JOIN etablissementadresse AS etablissementadressesite
                ON '.$informations.'.ID_GENRE = '.GenreEtablissement::SITE.'
                AND etablissementadressesite.ID_ETABLISSEMENT = ('.self::enfantSite($etablissement).')
            LEFT JOIN adressecommune AS adressecommunesite
                ON etablissementadressesite.NUMINSEE_COMMUNE = adressecommunesite.NUMINSEE_COMMUNE
            LEFT JOIN etablissementadresse AS etablissementadressecell
                ON etablissementadressecell.ID_ETABLISSEMENT = (
                    SELECT lien_cellule.ID_ETABLISSEMENT FROM etablissementlie lien_cellule
                    WHERE lien_cellule.ID_FILS_ETABLISSEMENT = '.$etablissement.'.ID_ETABLISSEMENT LIMIT 1
                )
            LEFT JOIN adressecommune AS adressecommunecell
                ON etablissementadressecell.NUMINSEE_COMMUNE = adressecommunecell.NUMINSEE_COMMUNE';
    }

    public static function enfantSite(string $etablissement): string
    {
        return "SELECT lien_enfant.ID_FILS_ETABLISSEMENT
            FROM etablissementlie lien_enfant
            INNER JOIN etablissementinformationsactuel info_enfant
                ON info_enfant.ID_ETABLISSEMENT = lien_enfant.ID_FILS_ETABLISSEMENT
            WHERE lien_enfant.ID_ETABLISSEMENT = $etablissement.ID_ETABLISSEMENT
            ORDER BY (COALESCE(info_enfant.EFFECTIFPUBLIC_ETABLISSEMENTINFORMATIONS, 0)
                + COALESCE(info_enfant.EFFECTIFPERSONNEL_ETABLISSEMENTINFORMATIONS, 0)) DESC,
                lien_enfant.ID_FILS_ETABLISSEMENT ASC
            LIMIT 1";
    }

    public static function expression(string $etablissement, string $informations): string
    {
        return "CASE
            WHEN $informations.ID_GENRE = ".GenreEtablissement::CELLULE." THEN (
                SELECT lien_parent.ID_ETABLISSEMENT FROM etablissementlie lien_parent
                WHERE lien_parent.ID_FILS_ETABLISSEMENT = $etablissement.ID_ETABLISSEMENT
                ORDER BY lien_parent.ID_ETABLISSEMENT LIMIT 1
            )
            WHEN $informations.ID_GENRE = ".GenreEtablissement::SITE.' THEN ('.self::enfantSite($etablissement).")
            ELSE $etablissement.ID_ETABLISSEMENT
        END";
    }
}
