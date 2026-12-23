<?php

declare(strict_types=1);

namespace App\Tests;

use App\Controller\AppController;
use App\Routing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RoutingTest extends TestCase
{
    /** @var list<mixed> co wywołał router: nazwa metody i jej parametry */
    private array $called = [];

    private Routing $routing;

    protected function setUp(): void
    {
        $record = function (mixed ...$call): void {
            $this->called = $call;
        };
        $controller = new class ($record) extends AppController {
            public function __construct(private readonly \Closure $record)
            {
            }

            public function index(): void
            {
                ($this->record)('index');
            }

            public function show(int $id): void
            {
                ($this->record)('show', $id);
            }

            public function save(): void
            {
                ($this->record)('save');
            }
        };

        $this->routing = new Routing([$controller::class => static fn (): AppController => $controller]);
        $this->routing->get('/', $controller::class, 'index');
        $this->routing->get('/loops/{id}', $controller::class, 'show');
        $this->routing->post('/loops/new', $controller::class, 'save');
    }

    #[DataProvider('knownAddresses')]
    public function testCallsTheMatchingAction(string $method, string $uri, array $expectedCall): void
    {
        self::assertTrue($this->routing->dispatch($method, $uri));
        self::assertSame($expectedCall, $this->called);
    }

    /**
     * @return array<string, array{string, string, list<mixed>}>
     */
    public static function knownAddresses(): array
    {
        return [
            'static path' => ['GET', '/', ['index']],
            'id from the path as a number' => ['GET', '/loops/12', ['show', 12]],
            'query string is not part of the path' => ['GET', '/loops/12?collab=sent', ['show', 12]],
            'POST' => ['POST', '/loops/new', ['save']],
            'HEAD works like GET' => ['HEAD', '/loops/12', ['show', 12]],
        ];
    }

    // false = index.php pokazuje stronę 404
    #[DataProvider('unknownAddresses')]
    public function testUnknownAddressCallsNothing(string $method, string $uri): void
    {
        self::assertFalse($this->routing->dispatch($method, $uri));
        self::assertSame([], $this->called);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unknownAddresses(): array
    {
        return [
            'no such path' => ['GET', '/nope'],
            'id is not a number' => ['GET', '/loops/abc'],
            'negative id' => ['GET', '/loops/-1'],
            'something after the id' => ['GET', '/loops/12/x'],
            'wrong method' => ['GET', '/loops/new'],
            'port at the end of the path' => ['GET', '/loops/1:80'],
            'double slash' => ['GET', '//nope'],
        ];
    }
}
