<?php

declare(strict_types=1);

namespace App\Tests\Service\RessourcesSpecialisees;

use App\Entity\Classement;
use App\Entity\EtablissementActivite;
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
