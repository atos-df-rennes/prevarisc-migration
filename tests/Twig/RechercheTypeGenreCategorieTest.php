<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Dto\Repository\DossierSearchResultDto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class RechercheTypeGenreCategorieTest extends TestCase
{
    #[DataProvider('affichageProvider')]
    public function testAffichageDesElementsEtSeparateurs(array $item, string $expected, ?string $commune = null): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 2).'/templates'));
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => $path));

        $html = $twig->render('search/results/_type_genre_categorie.html.twig', ['item' => $item, 'commune' => $commune]);
        $this->assertSame('' !== $expected, str_contains($html, '<br/>'));
        $html = preg_replace('/\s+/', ' ', $html);
        $html = preg_replace('/<img[^>]*>/', '[icône]', $html);

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertSame($expected, trim(preg_replace('/\s+/u', ' ', $text)));
    }

    public static function affichageProvider(): iterable
    {
        $item = [
            'ID_TYPE' => 1,
            'LIBELLE_TYPE' => 'M',
            'LIBELLE_GENRE' => 'Etablissement',
            'ID_CATEGORIE' => 1,
            'LIBELLE_CATEGORIE' => 'Première catégorie',
        ];

        yield 'tous les éléments' => [$item, '[icône] M - Cat. 1 - ETAB'];
        yield 'sans catégorie' => [array_replace($item, ['ID_CATEGORIE' => null]), '[icône] M - ETAB'];
        yield 'sans icône' => [array_replace($item, ['ID_TYPE' => null]), 'M - Cat. 1 - ETAB'];
        yield 'sans genre' => [array_replace($item, ['LIBELLE_GENRE' => null]), '[icône] M - Cat. 1'];
        yield 'sans libellé du type' => [array_replace($item, ['LIBELLE_TYPE' => null]), '[icône] - Cat. 1 - ETAB'];
        yield 'icône et genre uniquement' => [array_replace($item, ['LIBELLE_TYPE' => null, 'ID_CATEGORIE' => null]), '[icône] - ETAB'];
        yield 'type et catégorie uniquement' => [array_replace($item, ['ID_TYPE' => null, 'LIBELLE_GENRE' => null]), 'M - Cat. 1'];
        yield 'catégorie uniquement' => [array_replace($item, ['ID_TYPE' => null, 'LIBELLE_TYPE' => null, 'LIBELLE_GENRE' => null]), 'Cat. 1'];
        yield 'aucun élément' => [array_replace($item, ['ID_TYPE' => null, 'LIBELLE_TYPE' => null, 'LIBELLE_GENRE' => null, 'ID_CATEGORIE' => null]), ''];
        yield 'avec commune' => [$item, '[icône] M - Cat. 1 - ETAB - Bordeaux', 'Bordeaux'];
        yield 'commune seule' => [array_replace($item, ['ID_TYPE' => null, 'LIBELLE_TYPE' => null, 'LIBELLE_GENRE' => null, 'ID_CATEGORIE' => null]), 'Bordeaux', 'Bordeaux'];
    }

    public function testEchappementDesLibellesDuClassement(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 2).'/templates'), ['autoescape' => 'html']);
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => $path));

        $html = $twig->render('search/results/_type_genre_categorie.html.twig', [
            'item' => [
                'ID_TYPE' => null,
                'LIBELLE_TYPE' => 'M & <N>',
                'ID_CATEGORIE' => null,
                'LIBELLE_GENRE' => null,
            ],
            'commune' => 'A & <B>',
        ]);

        $this->assertStringContainsString('<span class="lettre-type">M &amp; &lt;N&gt;</span>', $html);
        $this->assertStringContainsString('<span class="commune-etablissement">A &amp; &lt;B&gt;</span>', $html);
    }

    #[DataProvider('parentDossierProvider')]
    public function testAffichageParentDansRechercheDossiers(?string $parent, bool $parentAffiche): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 2).'/templates'), ['autoescape' => 'html']);
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => $path));
        $twig->addFunction(new TwigFunction('path', static fn (string $route, array $parameters): string => '/'.$route.'/'.$parameters['id']));
        $twig->addFunction(new TwigFunction('platau_temps_restant', static fn (): string => ''));
        $twig->addFunction(new TwigFunction('platau_couleur_temps_restant', static fn (): string => ''));
        $twig->addFilter(new TwigFilter('dossier_avis_badge', static fn (): string => ''));

        $item = DossierSearchResultDto::fromArray([
            'ID_ETABLISSEMENT' => 42,
            'LIBELLE_ETABLISSEMENTINFORMATIONS' => 'Cellule',
            'LIBELLE_ETABLISSEMENT_PERE' => $parent,
            'LIBELLE_COMMUNE' => 'Bordeaux',
            'ID_DOSSIER' => 12,
            'LIBELLE_DOSSIERTYPE' => 'Visite',
            'LIBELLE_DOSSIERNATURE' => 'Périodique',
        ]);
        $html = $twig->render('search/results/_dossier_tab.html.twig', ['item' => $item]);

        $this->assertSame($parentAffiche, str_contains($html, '[ Parent &amp; associé ]'));
        if ($parentAffiche) {
            $this->assertMatchesRegularExpression('~</a>\\s*\\[ Parent &amp; associé \\]~', $html);
        }
        $this->assertStringContainsString('<span class="commune-etablissement">Bordeaux</span>', $html);
    }

    public static function parentDossierProvider(): iterable
    {
        yield 'parent direct' => ['Parent & associé', true];
        yield 'sans parent' => [null, false];
        yield 'nom du parent vide' => ['', false];
    }

    #[DataProvider('pictogrammeProvider')]
    public function testAffichageEtablissementLie(bool $pictogrammeDisponible): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 2).'/templates'));
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => $path));
        $twig->addFunction(new TwigFunction('asset_exist', static fn (string $path): bool => $pictogrammeDisponible));
        $twig->addFunction(new TwigFunction('path', static fn (string $route, array $parameters): string => '/etablissement/'.$parameters['id'].'/informations'));

        $html = $twig->render('etablissement/_informations/_etablissement_lies.html.twig', [
            'etablissement' => [
                'id' => 42,
                'latestInformations' => [
                    'libelle' => 'Établissement lié',
                    'genre' => ['id' => 2, 'libelle' => 'Etablissement'],
                    'statut' => ['id' => 2],
                    'type' => ['id' => 1, 'libelle' => 'M'],
                    'categorie' => ['id' => 5, 'libelle' => '5e catégorie'],
                ],
                'filsActifs' => [[]],
                'categorieEffective' => ['id' => 5, 'libelle' => '5e catégorie'],
                'adresses' => [],
                'dossierDonnantAvis' => null,
            ],
        ]);

        $this->assertStringContainsString('class="etablissement slide"', $html);
        $this->assertMatchesRegularExpression('/Établissement lié.*<br\/>.*class="lettre-type">M.*Cat\..*class="categorie-etablissement" title="[^"]+">5.*class="genre-etablissement">ETAB/s', $html);
        $this->assertStringContainsString('title="5e&#x20;cat&#x00E9;gorie"', $html);
        $this->assertSame($pictogrammeDisponible, str_contains($html, 'images/types/b/icone-type-M.png'));
    }

    public static function pictogrammeProvider(): iterable
    {
        yield 'pictogramme disponible' => [true];
        yield 'pictogramme absent' => [false];
    }

    #[DataProvider('categorieStockeeProvider')]
    public function testCategorieEffectiveEtablissementLie(?array $categorieStockee): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 2).'/templates'));
        $twig->addFunction(new TwigFunction('path', static fn (string $route, array $parameters): string => '/etablissement/'.$parameters['id']));

        $html = $twig->render('etablissement/_informations/_etablissement_lies.html.twig', [
            'etablissement' => [
                'id' => 42,
                'latestInformations' => [
                    'libelle' => 'Cellule',
                    'genre' => ['id' => 3, 'libelle' => 'Cellule'],
                    'statut' => ['id' => 2],
                    'categorie' => $categorieStockee,
                ],
                'categorieEffective' => ['id' => 5, 'libelle' => '5e catégorie'],
                'filsActifs' => [],
                'parent' => null,
                'dossierDonnantAvis' => null,
            ],
        ]);

        $this->assertMatchesRegularExpression('/class="categorie-etablissement"[^>]*>5</', $html);
    }

    public static function categorieStockeeProvider(): iterable
    {
        yield 'catégorie différente' => [['id' => 1, 'libelle' => '1re catégorie']];
        yield 'catégorie absente' => [null];
    }
}
