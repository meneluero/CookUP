<?php

declare(strict_types=1);

namespace App\Exception;

use InvalidArgumentException;

/*
 Błędne dane od użytkownika (zły filtr, zły plik). Zamiast gotowego zdania niesie klucz tekstu
 z lang/*.php i wstawki - przetłumaczy go kontroler, więc klasy pomocnicze nie muszą znać języka.
*/
final class ValidationException extends InvalidArgumentException
{
    public function __construct(string $messageKey, public readonly array $params = [])
    {
        parent::__construct($messageKey);
    }
}
