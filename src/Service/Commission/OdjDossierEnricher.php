<?php

declare(strict_types=1);

namespace App\Service\Commission;

use App\Dto\Repository\DossierAffectationDto;
use App\Dto\Repository\SqlTypeHelper;
use App\Entity\Commune;
use App\Entity\EtablissementAdresse;
use App\Repository\EtablissementAdresseRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

final readonly class OdjDossierEnricher
{
    public function __construct(
        private Connection $connection,
        private EtablissementAdresseRepository $adresseRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param DossierAffectationDto[] $dossiers
     *
     * @return DossierAffectationDto[]
     */
    public function enrich(array $dossiers): array
    {
        if ([] === $dossiers) {
            return [];
        }

        $dossierIds = array_map(static fn (DossierAffectationDto $dossier): int => (int) $dossier->ID_DOSSIER, $dossiers);
        $etablissements = array_map(
            static fn (mixed $id): int => SqlTypeHelper::toInt($id) ?? 0,
            $this->connection->fetchAllKeyValue(
                'SELECT ed.ID_DOSSIER, MIN(ed.ID_ETABLISSEMENT) AS ID_ETABLISSEMENT
                 FROM etablissementdossier ed
                 JOIN etablissement e ON ed.ID_ETABLISSEMENT = e.ID_ETABLISSEMENT
                 WHERE ed.ID_DOSSIER IN (:ids) AND e.DATESUPPRESSION_ETABLISSEMENT IS NULL
                 GROUP BY ed.ID_DOSSIER',
                ['ids' => $dossierIds],
                ['ids' => ArrayParameterType::INTEGER]
            )
        );

        if ([] === $etablissements) {
            return $dossiers;
        }

        $etablissementIds = array_values(array_unique($etablissements));
        $libelles = $this->connection->fetchAllAssociativeIndexed(
            'SELECT ei.ID_ETABLISSEMENT, ei.LIBELLE_ETABLISSEMENTINFORMATIONS
             FROM etablissementinformations ei
             WHERE ei.ID_ETABLISSEMENT IN (:ids)
             AND ei.ID_ETABLISSEMENTINFORMATIONS = (
                 SELECT ei2.ID_ETABLISSEMENTINFORMATIONS
                 FROM etablissementinformations ei2
                 WHERE ei2.ID_ETABLISSEMENT = ei.ID_ETABLISSEMENT
                 ORDER BY ei2.DATE_ETABLISSEMENTINFORMATIONS DESC
                 LIMIT 1
             )',
            ['ids' => $etablissementIds],
            ['ids' => ArrayParameterType::INTEGER]
        );

        $parents = [];
        foreach ($this->connection->fetchAllAssociative(
            'SELECT el.ID_FILS_ETABLISSEMENT, ei.LIBELLE_ETABLISSEMENTINFORMATIONS
             FROM etablissementlie el
             JOIN etablissementinformations ei ON el.ID_ETABLISSEMENT = ei.ID_ETABLISSEMENT
                 AND ei.DATE_ETABLISSEMENTINFORMATIONS = (
                     SELECT MAX(ei2.DATE_ETABLISSEMENTINFORMATIONS)
                     FROM etablissementinformations ei2
                     WHERE ei2.ID_ETABLISSEMENT = el.ID_ETABLISSEMENT
                 )
             WHERE el.ID_FILS_ETABLISSEMENT IN (:ids)',
            ['ids' => $etablissementIds],
            ['ids' => ArrayParameterType::INTEGER]
        ) as $row) {
            $parents[SqlTypeHelper::toInt($row['ID_FILS_ETABLISSEMENT']) ?? 0][] = ['LIBELLE_ETABLISSEMENTINFORMATIONS' => $row['LIBELLE_ETABLISSEMENTINFORMATIONS']];
        }

        $documents = [];
        foreach ($this->connection->fetchAllAssociative(
            'SELECT ID_DOSSIER, NUM_DOCURBA FROM dossierdocurba WHERE ID_DOSSIER IN (:ids)',
            ['ids' => array_keys($etablissements)],
            ['ids' => ArrayParameterType::INTEGER]
        ) as $row) {
            $documents[SqlTypeHelper::toInt($row['ID_DOSSIER']) ?? 0][] = ['NUM_DOCURBA' => $row['NUM_DOCURBA']];
        }

        $preventionnistes = [];
        foreach ($this->connection->fetchAllAssociative(
            'SELECT dp.ID_DOSSIER, ui.NOM_UTILISATEURINFORMATIONS, ui.PRENOM_UTILISATEURINFORMATIONS
             FROM dossierpreventionniste dp
             JOIN utilisateur u ON dp.ID_PREVENTIONNISTE = u.ID_UTILISATEUR
             JOIN utilisateurinformations ui ON u.ID_UTILISATEURINFORMATIONS = ui.ID_UTILISATEURINFORMATIONS
             WHERE dp.ID_DOSSIER IN (:ids)',
            ['ids' => array_keys($etablissements)],
            ['ids' => ArrayParameterType::INTEGER]
        ) as $row) {
            $preventionnistes[SqlTypeHelper::toInt($row['ID_DOSSIER']) ?? 0][] = [
                'NOM_UTILISATEURINFORMATIONS' => $row['NOM_UTILISATEURINFORMATIONS'],
                'PRENOM_UTILISATEURINFORMATIONS' => $row['PRENOM_UTILISATEURINFORMATIONS'],
            ];
        }

        $infosEtablissements = [];
        $this->entityManager->createQuery(
            'SELECT e, ei FROM App\Entity\Etablissement e
             LEFT JOIN e.informations ei
             WHERE e.id IN (:ids)
             ORDER BY ei.id ASC'
        )->setParameter('ids', $etablissementIds)->getResult();

        foreach ($etablissementIds as $id) {
            /** @var EtablissementAdresse[] $etablissementAdresses */
            $etablissementAdresses = $this->adresseRepository->get($id);
            $adresses = array_map(
                static fn (EtablissementAdresse $adresse): array => ['LIBELLE_COMMUNE' => $adresse->getCommune() instanceof Commune ? $adresse->getCommune()->getLibelle() : null],
                $etablissementAdresses
            );
            $infosEtablissements[$id] = [
                'informations' => $libelles[$id] ?? ['LIBELLE_ETABLISSEMENTINFORMATIONS' => ''],
                'adresses' => $adresses,
                'parents' => $parents[$id] ?? [],
            ];
        }

        foreach ($dossiers as $dossier) {
            $id = (int) $dossier->ID_DOSSIER;
            if (isset($etablissements[$id])) {
                $dossier->infosEtab = $infosEtablissements[$etablissements[$id]];
                $dossier->listeDocUrba = $documents[$id] ?? [];
                $dossier->preventionnistes = $preventionnistes[$id] ?? [];
            }
        }

        return $dossiers;
    }
}
