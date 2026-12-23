<?php

declare(strict_types=1);

namespace App\Controller;

// Nieznany adres /api/... i nieoczekiwany błąd w API: JSON zamiast strony HTML (dla zwykłych adresów robi to DefaultController).
final class ApiErrorController extends ApiController
{
    public function notFound(): never
    {
        $this->jsonError(404, 'error.not_found');
    }

    public function serverError(): never
    {
        $this->jsonError(500, 'error.server');
    }
}
