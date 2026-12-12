<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\Translator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    public function testReplacesParametersInBothLanguages(): void
    {
        $params = ['used' => 4, 'limit' => 5];

        self::assertSame('Wykorzystane pętle w planie Starter: 4 z 5.', (new Translator('pl'))->get('loop.limit_usage', $params));
        self::assertSame('4 / 5 loops used on the Starter plan.', (new Translator('en'))->get('loop.limit_usage', $params));
    }

    public function testMissingKeyReturnsTheKey(): void
    {
        self::assertSame('no.such.key', (new Translator('pl'))->get('no.such.key'));
    }

    public function testRejectsUnsupportedLanguage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Translator('de');
    }

    #[DataProvider('languageValues')]
    public function testLanguageFromFallsBackToPolish(mixed $value, string $expected): void
    {
        self::assertSame($expected, Translator::languageFrom($value));
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function languageValues(): array
    {
        return [
            'English' => ['en', 'en'],
            'Polish' => ['pl', 'pl'],
            'unsupported language' => ['de', 'pl'],
            'missing cookie' => [null, 'pl'],
            'array instead of text' => [['en'], 'pl'],
        ];
    }

    // nowy tekst = klucz w obu plikach (AGENTS.md); te same {parametry}, bo kod podstawia je bez względu na język
    public function testCatalogsHaveTheSameKeysAndParameters(): void
    {
        $polish = require dirname(__DIR__, 2) . '/lang/pl.php';
        $english = require dirname(__DIR__, 2) . '/lang/en.php';

        self::assertSame([], array_keys(array_diff_key($polish, $english)), 'Keys missing in lang/en.php');
        self::assertSame([], array_keys(array_diff_key($english, $polish)), 'Keys missing in lang/pl.php');

        foreach ($polish as $key => $text) {
            self::assertNotSame('', trim($text), 'Empty Polish text: ' . $key);
            self::assertNotSame('', trim($english[$key]), 'Empty English text: ' . $key);
            self::assertSame(self::parameters($text), self::parameters($english[$key]), 'Different parameters: ' . $key);
        }
    }

    /**
     * @return list<string> nazwy {parametrów} w tekście, posortowane
     */
    private static function parameters(string $text): array
    {
        preg_match_all('/\{(\w+)\}/', $text, $matches);
        $names = array_values(array_unique($matches[1]));
        sort($names);

        return $names;
    }
}
