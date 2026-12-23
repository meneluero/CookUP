<?php

declare(strict_types=1);

namespace App;

use App\Controller\AppController;

final class Routing
{
    private array $routes = [];

    /**
     * Fabryki kontrolerów, które potrzebują zależności (np. repozytorium).
     * Kontrolery bez zależności router tworzy sam przez new.
     *
     * @param array<class-string<AppController>, callable(): AppController> $controllerFactories
     */
    public function __construct(private readonly array $controllerFactories = [])
    {
    }

    public function get(string $path, string $controller, string $action): void
    {
        $this->add('GET', $path, $controller, $action);
    }

    public function post(string $path, string $controller, string $action): void
    {
        $this->add('POST', $path, $controller, $action);
    }

    // PATCH i DELETE wysyła tylko JavaScript (fetch) - zwykły formularz HTML zna jedynie GET i POST
    public function patch(string $path, string $controller, string $action): void
    {
        $this->add('PATCH', $path, $controller, $action);
    }

    public function delete(string $path, string $controller, string $action): void
    {
        $this->add('DELETE', $path, $controller, $action);
    }

    private function add(
        string $method,
        string $path,
        string $controller,
        string $action,
    ): void {
        $this->routes[] = [
            'method' => $method,
            'pattern' => $this->createPattern($path),
            'controller' => $controller,
            'action' => $action,
        ];
    }

    /*
     Funkcja dzieli ścieżkę na fragmenty. Zwykłe fragmenty pozostawia bez zmian,
     a fragment zapisany w klamrach, na przykład {id}, zamienia na nazwany
     parametr przyjmujący cyfry. Następnie ponownie składa ścieżkę w wyrażenie regularne.
    */
    private function createPattern(string $path): string
    {
        $parts = explode('/', $path);

        foreach ($parts as &$part) {
            if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
                $parameterName = trim($part, '{}');
                $part = '(?P<' . $parameterName . '>\d+)';
                continue;
            }

            $part = preg_quote($part, '~');
        }
        unset($part);

        return '~^' . implode('/', $parts) . '$~';
    }

    public function dispatch(string $method, string $uri): bool
    {
        // bez parse_url(): dla adresów typu "//x" albo "/loops/1:80" nie zwraca ścieżki i zamiast 404 byłaby strona główna
        $path = explode('?', $uri, 2)[0];

        // HEAD to GET bez treści odpowiedzi (np. curl -I), więc obsługujemy go trasami GET.
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            $parameters = array_filter(
                $matches,
                static fn (int|string $key): bool => is_string($key),
                ARRAY_FILTER_USE_KEY,
            );

            $parameters = array_map(
                static fn (string $value): int|string =>
                    ctype_digit($value) ? (int) $value : $value,
                $parameters,
            );

            $controllerClass = $route['controller'];
            $controller = isset($this->controllerFactories[$controllerClass])
                ? ($this->controllerFactories[$controllerClass])()
                : new $controllerClass();

            if (!$controller instanceof AppController) {
                throw new \RuntimeException('Invalid controller');
            }

            $controller->{$route['action']}(...$parameters);

            return true;
        }

        return false;
    }
}
