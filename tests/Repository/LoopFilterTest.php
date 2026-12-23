<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Exception\ValidationException;
use App\Repository\LoopFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LoopFilterTest extends TestCase
{
    public function testBuildsFilterFromQuery(): void
    {
        $filter = LoopFilter::fromQuery([
            'genre' => 'Trap',
            'bpm_min' => '120',
            'bpm_max' => '140',
            'key' => 'C minor',
            'q' => '  rhodes  ',
            'sort' => 'bpm_asc',
            'favorites' => '1',
        ]);

        self::assertSame('Trap', $filter->genre);
        self::assertSame(120, $filter->bpmMin);
        self::assertSame(140, $filter->bpmMax);
        self::assertSame('C minor', $filter->key);
        self::assertSame('rhodes', $filter->search);
        self::assertSame('bpm_asc', $filter->sort);
        self::assertTrue($filter->favoritesOnly);
    }

    public function testEmptyQueryMeansNoFilters(): void
    {
        $filter = LoopFilter::fromQuery(['genre' => '', 'q' => '   ', 'bpm_min' => '']);

        self::assertNull($filter->genre);
        self::assertNull($filter->search);
        self::assertNull($filter->bpmMin);
        self::assertSame('latest', $filter->sort);
        self::assertFalse($filter->favoritesOnly);
    }

    // wartości graniczne przechodzą; długość wyszukiwania liczymy w znakach, nie w bajtach
    public function testAcceptsBoundaryValues(): void
    {
        $filter = LoopFilter::fromQuery(['bpm_min' => '40', 'bpm_max' => '300', 'q' => str_repeat('ż', 100)]);

        self::assertSame(40, $filter->bpmMin);
        self::assertSame(300, $filter->bpmMax);
        self::assertSame(100, mb_strlen((string) $filter->search));
    }

    #[DataProvider('invalidQueries')]
    public function testRejectsInvalidQuery(array $query, string $expectedKey): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($expectedKey);

        LoopFilter::fromQuery($query);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidQueries(): array
    {
        return [
            'BPM below minimum' => [['bpm_min' => '39'], 'validation.bpm'],
            'BPM above maximum' => [['bpm_max' => '301'], 'validation.bpm'],
            'BPM not a number' => [['bpm_min' => '12a'], 'validation.bpm'],
            'negative BPM' => [['bpm_min' => '-5'], 'validation.bpm'],
            'BPM range reversed' => [['bpm_min' => '150', 'bpm_max' => '100'], 'filter.error.bpm_order'],
            'unknown sort' => [['sort' => 'price'], 'filter.error.sort'],
            'search too long' => [['q' => str_repeat('a', 101)], 'filter.error.search_too_long'],
            'array instead of text' => [['genre' => ['Trap']], 'filter.error.invalid'],
            'broken UTF-8 (?q=%ff)' => [['q' => "\xff"], 'filter.error.invalid'],
        ];
    }
}
