<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\AppController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Powrót po zalogowaniu i zmianie języka (?back=) może prowadzić tylko na naszą stronę - ochrona przed open redirect.
final class AppControllerTest extends TestCase
{
    #[DataProvider('backUrls')]
    public function testBackUrlStaysOnOurSite(string $url, string $expected): void
    {
        $controller = new class extends AppController {
            public function back(string $url): string
            {
                return $this->safeBackUrl($url, '/profile');
            }
        };

        self::assertSame($expected, $controller->back($url));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function backUrls(): array
    {
        return [
            'our page with filters' => ['/loops?genre=Trap', '/loops?genre=Trap'],
            'no address' => ['', '/profile'],
            'other site' => ['https://evil.example', '/profile'],
            'other site without protocol' => ['//evil.example', '/profile'],
            'backslash read by browsers as a slash' => ['/\\evil.example', '/profile'],
            'tab skipped by browsers' => ["/\t/evil.example", '/profile'],
            'new line (header injection)' => ["/loops\r\nX-Test: 1", '/profile'],
            'script' => ['javascript:alert(1)', '/profile'],
        ];
    }
}
