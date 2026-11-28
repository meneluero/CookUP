<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Loop;
use InvalidArgumentException;

/*
 Filtry listy pętli z adresu, np. /api/loops?genre=Trap&bpm_min=120&sort=bpm_asc.
 Parametry sprawdzamy raz, tutaj - repozytorium dostaje już poprawne wartości.
 Zły parametr = InvalidArgumentException z komunikatem dla użytkownika (API odpowiada 400).
*/
final readonly class LoopFilter
{
    // dozwolone wartości ?sort= (SQL dla każdej z nich jest w LoopRepository)
    public const SORTS = ['latest', 'bpm_asc', 'bpm_desc', 'title'];

    private const MAX_SEARCH_LENGTH = 100;

    public function __construct(
        public ?string $genre = null,
        public ?int $bpmMin = null,
        public ?int $bpmMax = null,
        public ?string $key = null,
        public ?string $search = null,
        public string $sort = 'latest',
        public bool $favoritesOnly = false,
    ) {
    }

    /**
     * @param array<string, mixed> $query parametry z adresu ($_GET)
     */
    public static function fromQuery(array $query): self
    {
        $bpmMin = self::bpm($query, 'bpm_min');
        $bpmMax = self::bpm($query, 'bpm_max');

        if ($bpmMin !== null && $bpmMax !== null && $bpmMin > $bpmMax) {
            throw new InvalidArgumentException('Minimum BPM cannot be higher than maximum BPM.');
        }

        $search = self::text($query, 'q');

        if ($search !== null && mb_strlen($search) > self::MAX_SEARCH_LENGTH) {
            throw new InvalidArgumentException('Search text can have at most ' . self::MAX_SEARCH_LENGTH . ' characters.');
        }

        $sort = self::text($query, 'sort') ?? 'latest';

        if (!in_array($sort, self::SORTS, true)) {
            throw new InvalidArgumentException('Unknown sort order.');
        }

        return new self(
            genre: self::text($query, 'genre'),
            bpmMin: $bpmMin,
            bpmMax: $bpmMax,
            key: self::text($query, 'key'),
            search: $search,
            sort: $sort,
            favoritesOnly: self::text($query, 'favorites') === '1',
        );
    }

    // pusty parametr = brak filtra; tablica (np. ?genre[]=x) to błąd
    private static function text(array $query, string $name): ?string
    {
        $value = $query[$name] ?? '';

        if (!is_string($value)) {
            throw new InvalidArgumentException('Invalid value of "' . $name . '".');
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private static function bpm(array $query, string $name): ?int
    {
        $value = self::text($query, $name);

        if ($value === null) {
            return null;
        }

        if (!ctype_digit($value) || (int) $value < Loop::MIN_BPM || (int) $value > Loop::MAX_BPM) {
            throw new InvalidArgumentException(
                'BPM must be a whole number between ' . Loop::MIN_BPM . ' and ' . Loop::MAX_BPM . '.'
            );
        }

        return (int) $value;
    }
}
