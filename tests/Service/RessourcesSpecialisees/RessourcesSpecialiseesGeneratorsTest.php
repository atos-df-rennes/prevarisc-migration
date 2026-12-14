<?php

declare(strict_types=1);

namespace App\Tests\Service\RessourcesSpecialisees;

use App\Entity\Classement;
use App\Entity\EtablissementActivite;
use App\Entity\EtablissementCategorie;
use App\Entity\Famille;
use App\Entity\IghClasse;
use App\Repository\ClassementRepository;
use App\Repository\DossierNatureListeRepository;
use App\Repository\EtablissementActiviteRepository;
use App\Repository\EtablissementCategorieRepository;
use App\Repository\FamilleRepository;
use App\Repository\IghClasseRepository;
use App\Service\RessourcesSpecialisees\Etablissement\Texter\RessourcesSpecialiseesBupTexter;
use App\Service\RessourcesSpecialisees\Etablissement\Texter\RessourcesSpecialiseesCampingTexter;
use App\Service\RessourcesSpecialisees\Etablissement\Texter\RessourcesSpecialiseesCelluleTexter;
use App\Service\RessourcesSpecialisees\Etablissement\Texter\RessourcesSpecialiseesErpTexter;
use App\Service\RessourcesSpecialisees\Etablissement\Texter\RessourcesSpecialiseesHabitationTexter;
use App\Service\RessourcesSpecialisees\Etablissement\Texter\RessourcesSpecialiseesIghTexter;
use App\Service\RessourcesSpecialisees\Etablissement\Texter\RessourcesSpecialiseesIopTexter;
use App\Service\RessourcesSpecialisees\Etablissement\Texter\RessourcesSpecialiseesManifestationTemporaireTexter;
use App\Service\RessourcesSpecialisees\Etablissement\Texter\RessourcesSpecialiseesZoneTexter;
use App\Service\RessourcesSpecialisees\RessourcesSpecialiseesDossierNameGenerator;
use App\Service\RessourcesSpecialisees\RessourcesSpecialiseesDossierTextGenerator;
use App\Service\RessourcesSpecialisees\RessourcesSpecialiseesEtablissementNameGenerator;
use App\Service\RessourcesSpecialisees\RessourcesSpecialiseesEtablissementTextGenerator;
use App\Service\RessourcesSpecialisees\RessourcesSpecialiseesTypesActivitesResolver;
use App\ValueObject\EtablissementTexter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class RessourcesSpecialiseesGeneratorsTest extends TestCase
{
    /**
     * @param array<string, list<string>> $criteres
     */
    #[DataProvider('resourceGenres')]
    public function testConserveLesNomsEtLibellesDesNeufGenres(int $genre, array $criteres, string $nom, string $libelle): void
    {
        $request = new Request([], ['ressource_specialisee_etablissement' => [
            'text' => '',
            'genre' => (string) $genre,
            'commissions' => '1',
            'groupements' => '0',
            'commune' => '1',
            ...$criteres,
        ]]);

        $this->assertSame($nom, RessourcesSpecialiseesEtablissementNameGenerator::fromRequest($request));
        $this->assertSame($libelle, $this->createTextGenerator()->fromRequest($request));
    }

    public static function resourceGenres(): iterable
    {
        $territoire = "Ignorer les groupements - Sur la commune de l'utilisateur";
        $commission = "Sur les commissions de l'utilisateur - ".$territoire;
        yield 'ERP sans sélection' => [2, [], 'etablissement_erp_0_0_1_0_1', 'Établissement (Tous les types - Toutes les catégories - '.$commission.')'];
        yield 'ERP sélectionné' => [2, ['typesActivites' => ['2', '1'], 'categories' => ['3']], 'etablissement_erp_2-1_3_1_0_1', 'Établissement (Activité 2-Activité 1 - Catégorie 3 - '.$commission.')'];
        yield 'ERP listes vides' => [2, ['typesActivites' => [], 'categories' => []], 'etablissement_erp___1_0_1', 'Établissement ('.$commission.')'];
        yield 'cellule sans sélection' => [3, [], 'etablissement_cell_0_0', 'Cellule (Tous les types - Toutes les catégories)'];
        yield 'cellule ignore les catégories' => [3, ['typesActivites' => ['2'], 'categories' => ['3']], 'etablissement_cell_2_0', 'Cellule (Activité 2 - Toutes les catégories)'];
        yield 'cellule liste vide' => [3, ['typesActivites' => []], 'etablissement_cell__0', 'Cellule ( - Toutes les catégories)'];
        yield 'habitation sans sélection' => [4, [], 'etablissement_hab_0_0_1', 'Habitation (Toutes les familles - '.$territoire.')'];
        yield 'habitation sélectionnée' => [4, ['familles' => ['2', '1']], 'etablissement_hab_2-1_0_1', 'Habitation (Famille 2-Famille 1 - '.$territoire.')'];
        yield 'IGH sans sélection' => [5, [], 'etablissement_igh_0_1_0_1', 'IGH (Toutes les classes - '.$commission.')'];
        yield 'IGH sélectionné' => [5, ['classes' => ['2']], 'etablissement_igh_2_1_0_1', 'IGH (Classe 2 - '.$commission.')'];
        yield 'BUP' => [6, [], 'etablissement_bup_0_1', 'BUP ('.$territoire.')'];
        yield 'camping' => [7, [], 'etablissement_camp_0_1', 'Camping ('.$territoire.')'];
        yield 'manifestation temporaire' => [8, [], 'etablissement_temp_0_1', 'Manifestation temporaire ('.$territoire.')'];
        yield 'IOP' => [9, [], 'etablissement_iop_0_1', 'IOP ('.$territoire.')'];
        yield 'zone sans sélection' => [10, [], 'etablissement_zone_0_0_1', 'Zone (Tous les classements - '.$territoire.')'];
        yield 'zone sélectionnée' => [10, ['classements' => ['2']], 'etablissement_zone_2_0_1', 'Zone (Classement 2 - '.$territoire.')'];
        yield 'référence inconnue' => [4, ['familles' => ['999']], 'etablissement_hab_999_0_1', 'Habitation ('.$territoire.')'];
    }

    public function testLibellePersonnalisePrioritaireMemeAvecGenreInconnu(): void
    {
        $request = new Request([], ['ressource_specialisee_etablissement' => ['genre' => '999', 'text' => 'Mon libellé']]);

        $this->assertSame('Mon libellé', $this->createTextGenerator()->fromRequest($request));
    }

    #[DataProvider('generatorTypes')]
    public function testRefuseUnGenreInconnu(bool $name): void
    {
        $request = new Request([], ['ressource_specialisee_etablissement' => ['genre' => '999', 'text' => '']]);
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Genre 999 inconnu');
        if ($name) {
            RessourcesSpecialiseesEtablissementNameGenerator::fromRequest($request);
        } else {
            $this->createTextGenerator()->fromRequest($request);
        }
    }

    public static function generatorTypes(): iterable
    {
        yield 'nom' => [true];
        yield 'texte' => [false];
    }

    private function createTextGenerator(): RessourcesSpecialiseesEtablissementTextGenerator
    {
        $activites = $this->createStub(EtablissementActiviteRepository::class);
        $activites->method('find')->willReturnCallback(static fn (string $id): EtablissementActivite => new EtablissementActivite()->setLibelle('Activité '.$id));
        $categories = $this->createStub(EtablissementCategorieRepository::class);
        $categories->method('find')->willReturnCallback(static fn (string $id): EtablissementCategorie => new EtablissementCategorie()->setLibelle('Catégorie '.$id));
        $familles = $this->createStub(FamilleRepository::class);
        $familles->method('find')->willReturnCallback(static fn (string $id): ?Famille => '999' === $id ? null : new Famille()->setLibelle('Famille '.$id));
        $classes = $this->createStub(IghClasseRepository::class);
        $classes->method('find')->willReturnCallback(static fn (string $id): IghClasse => new IghClasse()->setLibelle('Classe '.$id));
        $classements = $this->createStub(ClassementRepository::class);
        $classements->method('find')->willReturnCallback(static fn (string $id): Classement => new Classement()->setLibelle('Classement '.$id));
        $texter = new EtablissementTexter($activites, $categories, $familles, $classes, $classements);

        return new RessourcesSpecialiseesEtablissementTextGenerator(
            new RessourcesSpecialiseesZoneTexter($texter),
            new RessourcesSpecialiseesHabitationTexter($texter),
            new RessourcesSpecialiseesIghTexter($texter),
            new RessourcesSpecialiseesCelluleTexter($texter),
            new RessourcesSpecialiseesErpTexter($texter),
            new RessourcesSpecialiseesBupTexter($texter),
            new RessourcesSpecialiseesCampingTexter($texter),
            new RessourcesSpecialiseesIopTexter($texter),
            new RessourcesSpecialiseesManifestationTemporaireTexter($texter),
        );
    }

    /**
     * @param list<string>      $selection
     * @param list<string>|null $attendus
     * @param list<string>|null $exclus
     */
    #[DataProvider('activitySelections')]
    public function testNormaliseLesTypesActivites(string $mode, array $selection, ?array $attendus, ?array $exclus): void
    {
        $repository = $this->createConfiguredStub(EtablissementActiviteRepository::class, [
            'findActivityIds' => ['1', '2', '3'],
        ]);
        $resolver = new RessourcesSpecialiseesTypesActivitesResolver($repository);
        $data = $resolver->resolve([
            'text' => '',
            'genre' => 2,
            'modeTypesActivites' => $mode,
            'typesActivites' => $selection,
            'commissions' => '0',
            'groupements' => '0',
            'commune' => '0',
        ]);

        $this->assertSame($attendus, $data['typesActivites'] ?? null);
        $this->assertSame($exclus, $data['typesActivitesExclus'] ?? null);
    }

    public static function activitySelections(): iterable
    {
        yield 'tous ignore une ancienne sélection' => ['tous', ['1'], null, null];
        yield 'inclusion vide' => ['inclusion', [], null, null];
        yield 'inclusion multiple' => ['inclusion', ['1', '3'], ['1', '3'], null];
        yield 'exclusion vide' => ['exclusion', [], null, null];
        yield 'exclusion multiple' => ['exclusion', ['1', '3'], ['2'], ['1', '3']];
    }

    public function testRefuseExclusionDeTousLesTypes(): void
    {
        $repository = $this->createConfiguredStub(EtablissementActiviteRepository::class, [
            'findActivityIds' => ['1', '2'],
        ]);
        $this->expectException(\DomainException::class);
        new RessourcesSpecialiseesTypesActivitesResolver($repository)->resolve([
            'text' => '',
            'genre' => 3,
            'modeTypesActivites' => 'exclusion',
            'typesActivites' => ['1', '2'],
            'commissions' => false,
            'groupements' => false,
            'commune' => false,
        ]);
    }

    #[DataProvider('activityResourceGenres')]
    public function testNomEtLibelleEnModeExclusion(int $genre, string $nom, string $libelle): void
    {
        $repository = $this->createStub(EtablissementActiviteRepository::class);
        $repository->method('findActivityIds')->willReturn(['1', '2', '3']);
        $repository->method('find')->willReturnCallback(static fn (string $id): EtablissementActivite => new EtablissementActivite()->setLibelle('Activité '.$id));
        $data = new RessourcesSpecialiseesTypesActivitesResolver($repository)->resolve([
            'text' => '',
            'genre' => $genre,
            'modeTypesActivites' => 'exclusion',
            'typesActivites' => ['1', '3'],
            'commissions' => '0',
            'groupements' => '0',
            'commune' => '0',
        ]);
        $request = new Request([], ['ressource_specialisee_etablissement' => $data]);
        $texter = new EtablissementTexter(
            $repository,
            $this->createStub(EtablissementCategorieRepository::class),
            $this->createStub(FamilleRepository::class),
            $this->createStub(IghClasseRepository::class),
            $this->createStub(ClassementRepository::class),
        );
        $generator = new RessourcesSpecialiseesEtablissementTextGenerator(
            $this->createStub(RessourcesSpecialiseesZoneTexter::class),
            $this->createStub(RessourcesSpecialiseesHabitationTexter::class),
            $this->createStub(RessourcesSpecialiseesIghTexter::class),
            new RessourcesSpecialiseesCelluleTexter($texter),
            new RessourcesSpecialiseesErpTexter($texter),
            $this->createStub(RessourcesSpecialiseesBupTexter::class),
            $this->createStub(RessourcesSpecialiseesCampingTexter::class),
            $this->createStub(RessourcesSpecialiseesIopTexter::class),
            $this->createStub(RessourcesSpecialiseesManifestationTemporaireTexter::class),
        );

        $this->assertSame($nom, RessourcesSpecialiseesEtablissementNameGenerator::fromRequest($request));
        $this->assertSame($libelle, $generator->fromRequest($request));
    }

    public static function activityResourceGenres(): iterable
    {
        yield 'ERP' => [2, 'etablissement_erp_2_0_0_0_0', 'Établissement (Tous les types sauf Activité 1-Activité 3 - Toutes les catégories - Ignorer les commissions - Ignorer les groupements - Ignorer la commune)'];
        yield 'cellule' => [3, 'etablissement_cell_2_0', 'Cellule (Tous les types sauf Activité 1-Activité 3 - Toutes les catégories)'];
    }

    public function testEtablissementLitLesCriteresDansLeFormulaireSoumis(): void
    {
        $request = new Request([], [
            'ressource_specialisee_etablissement' => [
                'text' => '',
                'genre' => '2',
                'typesActivites' => ['3', '7'],
                'commissions' => '0',
                'groupements' => '0',
                'commune' => '1',
            ],
        ]);

        $erpTexter = $this->createMock(RessourcesSpecialiseesErpTexter::class);
        $erpTexter->expects($this->once())->method('generateText')->willReturn('Établissement (types 3 et 7)');
        $textGenerator = new RessourcesSpecialiseesEtablissementTextGenerator(
            $this->createStub(RessourcesSpecialiseesZoneTexter::class),
            $this->createStub(RessourcesSpecialiseesHabitationTexter::class),
            $this->createStub(RessourcesSpecialiseesIghTexter::class),
            $this->createStub(RessourcesSpecialiseesCelluleTexter::class),
            $erpTexter,
            $this->createStub(RessourcesSpecialiseesBupTexter::class),
            $this->createStub(RessourcesSpecialiseesCampingTexter::class),
            $this->createStub(RessourcesSpecialiseesIopTexter::class),
            $this->createStub(RessourcesSpecialiseesManifestationTemporaireTexter::class),
        );

        $this->assertSame('etablissement_erp_3-7_0_0_0_1', RessourcesSpecialiseesEtablissementNameGenerator::fromRequest($request));
        $this->assertSame('Établissement (types 3 et 7)', $textGenerator->fromRequest($request));
    }

    public function testDossierLitLesCriteresDansLeFormulaireSoumis(): void
    {
        $request = new Request([], [
            'ressource_specialisee_dossier' => [
                'text' => '',
            ],
        ]);
        $textGenerator = new RessourcesSpecialiseesDossierTextGenerator($this->createStub(DossierNatureListeRepository::class));

        $this->assertSame('dossier_0', RessourcesSpecialiseesDossierNameGenerator::fromRequest($request));
        $this->assertSame('Dossier (Toutes les natures)', $textGenerator->fromRequest($request));
    }

    /**
     * @param array<string, list<string>> $criteres
     */
    #[DataProvider('territorialResources')]
    public function testGenereLeNomEtLeLibelleAvecLesFiltresTerritoriaux(
        int $genre,
        string $prefixe,
        string $libelle,
        string $groupements,
        string $commune,
        array $criteres,
    ): void {
        $request = new Request([], [
            'ressource_specialisee_etablissement' => [
                'text' => '',
                'genre' => (string) $genre,
                'groupements' => $groupements,
                'commune' => $commune,
                ...$criteres,
            ],
        ]);
        $classementRepository = $this->createConfiguredStub(ClassementRepository::class, [
            'find' => new Classement()->setLibelle('A'),
        ]);
        $texter = new EtablissementTexter(
            $this->createStub(EtablissementActiviteRepository::class),
            $this->createStub(EtablissementCategorieRepository::class),
            $this->createStub(FamilleRepository::class),
            $this->createStub(IghClasseRepository::class),
            $classementRepository,
        );
        $generator = new RessourcesSpecialiseesEtablissementTextGenerator(
            new RessourcesSpecialiseesZoneTexter($texter),
            $this->createStub(RessourcesSpecialiseesHabitationTexter::class),
            $this->createStub(RessourcesSpecialiseesIghTexter::class),
            $this->createStub(RessourcesSpecialiseesCelluleTexter::class),
            $this->createStub(RessourcesSpecialiseesErpTexter::class),
            $this->createStub(RessourcesSpecialiseesBupTexter::class),
            new RessourcesSpecialiseesCampingTexter($texter),
            new RessourcesSpecialiseesIopTexter($texter),
            new RessourcesSpecialiseesManifestationTemporaireTexter($texter),
        );
        $texteGroupements = '1' === $groupements ? "Sur les groupements de l'utilisateur" : 'Ignorer les groupements';
        $texteCommune = '1' === $commune ? "Sur la commune de l'utilisateur" : 'Ignorer la commune';

        $this->assertSame($prefixe.$groupements.'_'.$commune, RessourcesSpecialiseesEtablissementNameGenerator::fromRequest($request));
        $this->assertSame($libelle.$texteGroupements.' - '.$texteCommune.')', $generator->fromRequest($request));
    }

    public static function territorialResources(): iterable
    {
        $genres = [
            [7, 'etablissement_camp_', 'Camping (', []],
            [8, 'etablissement_temp_', 'Manifestation temporaire (', []],
            [9, 'etablissement_iop_', 'IOP (', []],
            [10, 'etablissement_zone_0_', 'Zone (Tous les classements - ', []],
            [10, 'etablissement_zone_3_', 'Zone (A - ', ['classements' => ['3']]],
        ];
        foreach ($genres as [$genre, $prefixe, $libelle, $criteres]) {
            foreach (['0', '1'] as $groupements) {
                foreach (['0', '1'] as $commune) {
                    yield $prefixe.$groupements.'_'.$commune => [$genre, $prefixe, $libelle, $groupements, $commune, $criteres];
                }
            }
        }
    }
}
