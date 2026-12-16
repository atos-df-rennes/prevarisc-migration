<?php

namespace App\Constant;

final class TypePrescription
{
    public const int REGLEMENTAIRE = 0;

    public const int EXPLOITATION = 1;

    public const int AMELIORATION = 2;

    public const array ALL = [
        self::REGLEMENTAIRE,
        self::EXPLOITATION,
        self::AMELIORATION,
    ];

    /**
     * Libellés des catégories, renommées par le plugin Plugin_LibelleDossierPrescriptions.
     *
     * @return array<int, string>
     */
    public static function libelles(bool $personnalises): array
    {
        return $personnalises
            ? [
                self::REGLEMENTAIRE => 'Essais réalisés',
                self::EXPLOITATION => 'Prescriptions',
                self::AMELIORATION => 'Conclusions types',
            ]
            : [
                self::REGLEMENTAIRE => 'Rappels réglementaires',
                self::EXPLOITATION => "Prescriptions liées à l'exploitation",
                self::AMELIORATION => "Recommandations liées à l'amélioration du niveau de sécurité",
            ];
    }

    /**
     * Empêche l'instanciation de la classe.
     */
    private function __construct()
    {
    }
}
