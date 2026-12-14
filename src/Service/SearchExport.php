<?php

namespace App\Service;

use App\Constant\Avis;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Service d'export ODS (Calc) pour les recherches d'établissements et de dossiers.
 * Encapsule la construction du Spreadsheet PhpSpreadsheet et écrit sur php://output.
 */
class SearchExport
{
    /**
     * Exporte une liste d'établissements au format ODS sur php://output.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public function exportEtablissements(array $rows): void
    {
        $this->writeExport('Liste des établissements', [
            'Commune' => fn (array $row): string => $this->toStr($row['LIBELLE_COMMUNE'] ?? null),
            'Catégorie' => fn (array $row): string => $this->toStr($row['LIBELLE_CATEGORIE'] ?? null),
            'Type' => fn (array $row): string => $this->toStr($row['LIBELLE_TYPE'] ?? null),
            'Activité' => fn (array $row): string => $this->toStr($row['LIBELLE_ACTIVITE'] ?? null),
            'Commission compétente' => fn (array $row): string => $this->toStr($row['LIBELLE_COMMISSION'] ?? null),
            'Code/identifiant établissement' => fn (array $row): string => $this->toStr($row['NUMEROID_ETABLISSEMENT'] ?? null),
            'Libellé établissement' => fn (array $row): string => $this->toStr($row['LIBELLE_ETABLISSEMENTINFORMATIONS'] ?? null),
            'Statut' => fn (array $row): string => $this->toStr($row['LIBELLE_STATUT'] ?? null),
            'Avis' => fn (array $row): string => $this->toStr($row['LIBELLE_AVIS'] ?? null),
            'Date du dernier avis' => fn (array $row): ?string => $this->formatDate($row['DATE_DERNIER_AVIS'] ?? null),
            'Date du premier avis favorable' => fn (array $row): ?string => $this->formatDate($row['DATE_PREMIER_AVIS_FAVORABLE'] ?? null),
            'Date du premier avis défavorable consécutif' => fn (array $row): ?string => $this->formatDate($row['DATE_PREMIER_AVIS_DEFAVORABLE_CONSECUTIF'] ?? null),
            'Effectif total' => fn (array $row): int => $this->effectifPublic($row) + $this->effectifPersonnel($row),
            'Effectif public' => $this->effectifPublic(...),
            'Effectif personnel' => $this->effectifPersonnel(...),
            'Date de dernière visite' => fn (array $row): ?string => $this->formatDate($row['DATE_DERNIERE_VISITE'] ?? null),
            'Date de prochaine visite périodique' => $this->nextVisitDate(...),
            'Date de visite prévue' => fn (array $row): ?string => $this->formatDate($row['DATE_VISITE_PREVUE'] ?? null),
            'Adresse' => fn (array $row): string => trim($this->toStr($row['NUMERO_ADRESSE'] ?? null).' '.$this->toStr($row['LIBELLE_RUE'] ?? null).' '.$this->toStr($row['COMPLEMENT_ADRESSE'] ?? null).' '.$this->toStr($row['CODEPOSTAL_COMMUNE'] ?? null)),
            'Libellé du père/site' => fn (array $row): string => $this->toStr($row['LIBELLE_ETABLISSEMENT_PERE'] ?? null),
            'Genre' => fn (array $row): string => $this->toStr($row['LIBELLE_GENRE'] ?? null),
            'Préventionniste' => fn (array $row): string => trim($this->toStr($row['PRENOM_UTILISATEURINFORMATIONS'] ?? null).' '.$this->toStr($row['NOM_UTILISATEURINFORMATIONS'] ?? null)),
            'Présence de locaux à sommeil' => fn (array $row): string => ($row['LOCALSOMMEIL_ETABLISSEMENTINFORMATIONS'] ?? false) ? 'oui' : 'non',
            'Facteur de criticité' => $this->facteurDeCriticite(...),
            'Groupement(s)' => fn (array $row): string => $this->toStr($row['GROUPEMENTS'] ?? null),
        ], $rows);
    }

    /**
     * Exporte une liste de dossiers au format ODS sur php://output.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public function exportDossiers(array $rows): void
    {
        $this->writeExport('Liste des dossiers', [
            'Groupement' => fn (array $row): string => $this->toStr($row['LIBELLE_GROUPEMENT'] ?? null),
            'Commune' => fn (array $row): string => $this->toStr($row['LIBELLE_COMMUNE'] ?? null),
            'Catégorie' => fn (array $row): string => $this->toStr($row['LIBELLE_CATEGORIE'] ?? null),
            'Type' => fn (array $row): string => $this->toStr($row['LIBELLE_TYPE_ETABLISSEMENT'] ?? null),
            'Activité' => fn (array $row): string => $this->toStr($row['LIBELLE_ACTIVITE'] ?? null),
            'Code/identifiant établissement' => fn (array $row): string => $this->toStr($row['NUMEROID_ETABLISSEMENT'] ?? null),
            'Libellé établissement' => fn (array $row): string => $this->toStr($row['LIBELLE_ETABLISSEMENTINFORMATIONS'] ?? null),
            'Statut' => fn (array $row): string => $this->toStr($row['LIBELLE_STATUT'] ?? null),
            'Genre' => fn (array $row): string => $this->toStr($row['LIBELLE_GENRE'] ?? null),
            'Type du dossier' => fn (array $row): string => $this->toStr($row['LIBELLE_DOSSIERTYPE'] ?? null),
            'Nature du dossier' => fn (array $row): string => $this->toStr($row['LIBELLE_DOSSIERNATURE'] ?? null),
            'Date de création du dossier' => fn (array $row): ?string => $this->formatDate($row['DATEINSERT_DOSSIER'] ?? null),
            'Référence courrier' => fn (array $row): string => $this->toStr($row['REFCOURRIER_DOSSIER'] ?? null),
            'Objet du dossier' => fn (array $row): string => $this->toStr($row['OBJET_DOSSIER'] ?? null),
            'Numéro document urbanisme' => fn (array $row): string => $this->toStr($row['NUM_DOCURBA'] ?? null),
            'Date de visite' => fn (array $row): ?string => $this->formatDate($row['DATEVISITE_DOSSIER'] ?? null),
            'Date de la commission en salle' => fn (array $row): ?string => $this->formatDate($row['DATECOMM_DOSSIER'] ?? null),
            'Commission du dossier' => fn (array $row): string => $this->toStr($row['LIBELLE_COMMISSION'] ?? null),
            'Avis rapporteur' => fn (array $row): string => $this->toStr($row['LIBELLE_AVIS_RAPPORTEUR'] ?? null),
            'Avis commission' => fn (array $row): string => $this->toStr($row['LIBELLE_AVIS_COMMISSION'] ?? null),
            'Préventionniste en charge du dossier' => fn (array $row): string => trim($this->toStr($row['PRENOM_UTILISATEURINFORMATIONS'] ?? null).' '.$this->toStr($row['NOM_UTILISATEURINFORMATIONS'] ?? null)),
            'Pièces jointes ?' => fn (array $row): string => '' !== ($row['ID_PIECEJOINTE'] ?? '') ? 'Oui' : 'Non',
            'Identifiant PLATAU' => fn (array $row): string => $this->toStr($row['ID_PLATAU'] ?? null),
        ], $rows);
    }

    /**
     * @param array<string, callable(array<string, mixed>): (string|int|null)> $columns
     * @param array<int, array<string, mixed>>                                 $rows
     */
    private function writeExport(string $title, array $columns, array $rows): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->setActiveSheetIndex(0);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($title);

        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(10)->setBold(false);
        $sheet->getDefaultRowDimension()->setRowHeight(-1);

        $styleArray = [
            'borders' => ['allBorders' => ['style' => Border::BORDER_THIN]],
        ];
        $lastHeaderColumn = Coordinate::stringFromColumnIndex(count($columns));
        $sheet->getStyle('A1:'.$lastHeaderColumn.'1')->applyFromArray($styleArray);
        $sheet->getStyle('A1:'.$lastHeaderColumn.'1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:'.$lastHeaderColumn.'1')->getFont()->setSize(11)->setBold(true);

        $columnIndex = 1;
        foreach ($columns as $label => $_value) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($columnIndex).'1', $label);
            ++$columnIndex;
        }

        $line = 2;
        foreach ($rows as $row) {
            $columnIndex = 1;
            foreach ($columns as $value) {
                $cellValue = $value($row);
                $coordinate = Coordinate::stringFromColumnIndex($columnIndex).$line;
                if (is_string($cellValue)) {
                    $this->writeTextCell($sheet, $coordinate, $cellValue);
                } elseif (is_int($cellValue)) {
                    $sheet->setCellValue($coordinate, $cellValue);
                }
                ++$columnIndex;
            }
            ++$line;
        }

        $writer = IOFactory::createWriter($spreadsheet, 'Ods');
        $writer->save('php://output');
    }

    /**
     * Convertit une valeur mixed en string de façon sûre pour PHPStan level 10.
     *
     * @param mixed $value
     */
    private function toStr($value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Écrit une valeur texte dans une cellule en forçant le type STRING.
     * Empêche l'interprétation comme formule (spreadsheet formula injection)
     * pour les valeurs commençant par =, +, -, @.
     */
    private function writeTextCell(Worksheet $sheet, string $coordinate, mixed $value): void
    {
        $sheet->setCellValueExplicit($coordinate, is_scalar($value) ? (string) $value : '', DataType::TYPE_STRING);
    }

    /**
     * Formate une date en dd/mm/yyyy ou renvoie null pour une valeur absente ou invalide.
     *
     * @param mixed $rawDate Valeur brute YYYY-MM-DD (ou YYYY-MM-DD HH:MM:SS)
     */
    private function formatDate(mixed $rawDate): ?string
    {
        if (!is_string($rawDate) || '' === $rawDate) {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', substr($rawDate, 0, 10));
        if ($date instanceof \DateTime) {
            return $date->format('d/m/Y');
        }

        return null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function effectifPublic(array $row): int
    {
        return is_numeric($row['EFFECTIFPUBLIC_ETABLISSEMENTINFORMATIONS'] ?? null)
            ? (int) $row['EFFECTIFPUBLIC_ETABLISSEMENTINFORMATIONS']
            : 0;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function effectifPersonnel(array $row): int
    {
        return is_numeric($row['EFFECTIFPERSONNEL_ETABLISSEMENTINFORMATIONS'] ?? null)
            ? (int) $row['EFFECTIFPERSONNEL_ETABLISSEMENTINFORMATIONS']
            : 0;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function nextVisitDate(array $row): ?string
    {
        $lastVisit = $row['DATE_DERNIERE_VISITE'] ?? null;
        $periodicity = $row['PERIODICITE_ETABLISSEMENTINFORMATIONS'] ?? null;
        if (!is_string($lastVisit) || '' === $lastVisit || !is_numeric($periodicity) || 0 === (int) $periodicity) {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', substr($lastVisit, 0, 10));
        if (!$date instanceof \DateTime) {
            return null;
        }

        $date->modify('+'.(int) $periodicity.' months');

        return $date->format('d/m/Y');
    }

    /**
     * @param array<string, mixed> $row
     */
    private function facteurDeCriticite(array $row): string
    {
        $idAvis = is_numeric($row['ID_AVIS'] ?? null) ? (int) $row['ID_AVIS'] : 0;

        return Avis::DEFAVORABLE === $idAvis
            ? $this->toStr($row['FACTDANGE_DOSSIER'] ?? null)
            : '';
    }
}
