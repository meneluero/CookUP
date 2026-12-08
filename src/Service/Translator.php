<?php

declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;

/*
 Tłumaczenia interfejsu. Teksty są w lang/pl.php i lang/en.php jako "klucz => tekst",
 a {nazwa} w tekście zastępujemy wartością z $params, np. get('mail.welcome.body', ['name' => 'Ola']).
 Brakujący klucz wraca jako sam klucz - od razu widać go na stronie i w testach.
*/
final class Translator
{
    public const LANGUAGES = ['pl', 'en'];
    public const DEFAULT_LANGUAGE = 'pl';

    /** @var array<string, string> */
    private readonly array $messages;

    public function __construct(private readonly string $language)
    {
        if (!in_array($language, self::LANGUAGES, true)) {
            throw new InvalidArgumentException('Unsupported language: ' . $language);
        }

        $this->messages = require dirname(__DIR__, 2) . '/lang/' . $language . '.php';
    }

    // język z ciasteczka tylko wtedy, gdy jest na liście - w każdym innym przypadku polski
    public static function languageFrom(mixed $value): string
    {
        return in_array($value, self::LANGUAGES, true) ? $value : self::DEFAULT_LANGUAGE;
    }

    public function language(): string
    {
        return $this->language;
    }

    public function get(string $key, array $params = []): string
    {
        $replacements = [];

        foreach ($params as $name => $value) {
            $replacements['{' . $name . '}'] = (string) $value;
        }

        return strtr($this->messages[$key] ?? $key, $replacements);
    }
}
