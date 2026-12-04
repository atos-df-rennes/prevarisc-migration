<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class RechercheTypeGenreCategorieTest extends TestCase
{
    #[DataProvider('affichageProvider')]
    public function testAffichageDesElementsEtSeparateurs(array $item, string $expected): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 2).'/templates'));
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => $path));

        $html = $twig->render('search/results/_type_genre_categorie.html.twig', ['item' => $item]);
        $this->assertSame(substr_count($expected, "\n"), substr_count($html, '<br/>'));
        $html = preg_replace('/\s+/', ' ', $html);
        $html = preg_replace('/<img[^>]*>/', '[icône]', $html);
        $html = preg_replace('/<br\s*\/?>/', "\n", $html);

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = array_filter(array_map(
            static fn (string $line): string => trim(preg_replace('/\s+/u', ' ', $line)),
            explode("\n", $text),
        ), static fn (string $line): bool => '' !== $line);

        $this->assertSame($expected, implode("\n", $lines));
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

        yield 'tous les éléments' => [$item, "[icône] - ETAB\nM - 1"];
        yield 'sans catégorie' => [array_replace($item, ['ID_CATEGORIE' => null]), "[icône] - ETAB\nM"];
        yield 'sans icône' => [array_replace($item, ['ID_TYPE' => null]), "ETAB\nM - 1"];
        yield 'sans genre' => [array_replace($item, ['LIBELLE_GENRE' => null]), "[icône]\nM - 1"];
        yield 'sans libellé du type' => [array_replace($item, ['LIBELLE_TYPE' => null]), "[icône] - ETAB\n1"];
        yield 'première ligne uniquement' => [array_replace($item, ['LIBELLE_TYPE' => null, 'ID_CATEGORIE' => null]), '[icône] - ETAB'];
        yield 'deuxième ligne uniquement' => [array_replace($item, ['ID_TYPE' => null, 'LIBELLE_GENRE' => null]), 'M - 1'];
        yield 'aucun élément' => [array_replace($item, ['ID_TYPE' => null, 'LIBELLE_TYPE' => null, 'LIBELLE_GENRE' => null, 'ID_CATEGORIE' => null]), ''];
    }
}
