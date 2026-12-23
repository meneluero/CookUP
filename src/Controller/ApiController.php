<?php

declare(strict_types=1);

namespace App\Controller;

use JsonException;

/*
 Baza kontrolerów API (adresy /api/...). Odpowiada JSON-em zamiast widokiem HTML.
 Używa tych samych zabezpieczeń co AppController (requireUser, requireRole, requireCsrfToken),
 tylko nadpisuje to, co dzieje się przy odmowie: zamiast przekierowania lub strony błędu - JSON z kodem.
*/
abstract class ApiController extends AppController
{
    protected function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // błąd API: {"error": "przetłumaczony komunikat"} z kodem HTTP
    protected function jsonError(int $status, string $key, array $params = []): never
    {
        $this->json(['error' => $this->t($key, $params)], $status);
    }

    // 204 No Content - sukces bez treści odpowiedzi (np. po usunięciu)
    protected function noContent(): never
    {
        http_response_code(204);
        exit;
    }

    // dane wysłane przez fetch() jako JSON (np. {"status": "accepted"}); zły JSON albo nie obiekt = 400
    protected function jsonBody(): array
    {
        try {
            $data = json_decode((string) file_get_contents('php://input'), true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $data = null;
        }

        if (!is_array($data)) {
            $this->jsonError(400, 'error.invalid_json');
        }

        return $data;
    }

    // 401 - nie wiemy, kim jest użytkownik (brak logowania)
    protected function unauthorized(): never
    {
        $this->jsonError(401, 'error.sign_in_required');
    }

    // 403 - wiemy, kim jest, ale nie ma prawa (zła rola albo zły token CSRF)
    protected function forbidden(?string $message = null): never
    {
        $this->json(['error' => $message ?? $this->t('error.forbidden')], 403);
    }

    // fetch() wysyła token w nagłówku X-CSRF-Token; token jest tylko w HTML naszej strony, więc obca strona go nie zna
    protected function submittedCsrfToken(): string
    {
        return (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    }
}
