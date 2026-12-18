<?php

declare(strict_types=1);

namespace App\Tests\ValueObject;

use App\ValueObject\SearchPagination;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SearchPaginationTest extends TestCase
{
    #[DataProvider('currentPageProvider')]
    public function testCurrentPageIsAtLeastOne(int $currentPage, int $expected): void
    {
        $pagination = new SearchPagination([], 100, $currentPage, 10);

        $this->assertSame($expected, $pagination->getCurrentPage());
    }

    /**
     * @return \Iterator<string, array{int, int}>
     */
    public static function currentPageProvider(): \Iterator
    {
        yield 'page valide' => [3, 3];
        yield 'page zéro ramenée à 1' => [0, 1];
        yield 'page négative ramenée à 1' => [-5, 1];
    }

    #[DataProvider('pageCountProvider')]
    public function testGetPageCount(int $totalCount, int $itemsPerPage, int $expected): void
    {
        $pagination = new SearchPagination([], $totalCount, 1, $itemsPerPage);

        $this->assertSame($expected, $pagination->getPageCount());
    }

    /**
     * @return \Iterator<string, array{int, int, int}>
     */
    public static function pageCountProvider(): \Iterator
    {
        yield 'aucun résultat' => [0, 10, 0];
        yield 'division exacte' => [100, 10, 10];
        yield 'arrondi au supérieur' => [101, 10, 11];
        yield 'moins d\'une page' => [3, 10, 1];
        yield 'éléments par page à zéro' => [50, 0, 0];
    }

    /**
     * @param int[] $expected
     */
    #[DataProvider('pagesInRangeProvider')]
    public function testGetPagesInRange(int $totalCount, int $currentPage, array $expected): void
    {
        $pagination = new SearchPagination([], $totalCount, $currentPage, 10);

        $this->assertSame($expected, $pagination->getPagesInRange());
    }

    /**
     * @return \Iterator<string, array{int, int, int[]}>
     */
    public static function pagesInRangeProvider(): \Iterator
    {
        yield 'aucun résultat' => [0, 1, []];
        yield 'moins de 10 pages' => [50, 1, [1, 2, 3, 4, 5]];
        yield 'début de liste' => [250, 1, [1, 2, 3, 4, 5, 6, 7, 8, 9, 10]];
        yield 'page courante centrée' => [250, 12, [7, 8, 9, 10, 11, 12, 13, 14, 15, 16]];
        yield 'fin de liste recalée sur 10 pages' => [250, 25, [16, 17, 18, 19, 20, 21, 22, 23, 24, 25]];
        yield 'page courante au-delà de la dernière' => [250, 30, [16, 17, 18, 19, 20, 21, 22, 23, 24, 25]];
    }

    public function testAccessors(): void
    {
        $items = ['a', 'b'];
        $pagination = new SearchPagination($items, 42, 2, 20);

        $this->assertSame($items, $pagination->getItems());
        $this->assertSame(42, $pagination->getTotalCount());
        $this->assertSame(20, $pagination->getItemsPerPage());
    }
}
