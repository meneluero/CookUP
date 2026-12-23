<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\ValidationException;
use App\Repository\Repository;
use App\Service\UploadService;
use Throwable;

// Wspólna część formularzy z plikami (pętla i collab): sprawdzenie pliku i zapis w bazie razem z plikami.
abstract class UploadController extends AppController
{
    public function __construct(protected readonly UploadService $uploadService)
    {
    }

    /**
     * Sprawdza plik z pola $field i zwraca ścieżkę, pod którą zapisze go saveWithFiles().
     * Zły plik = null i komunikat dopisany do $errors.
     *
     * @param list<string> $errors
     */
    protected function checkFile(string $field, array $types, int $maxBytes, string $folder, array &$errors): ?string
    {
        try {
            return $this->uploadService->check($_FILES[$field] ?? null, $types, $maxBytes, $folder, $field);
        } catch (ValidationException $exception) {
            $errors[] = $this->t($exception->getMessage(), $exception->params);

            return null;
        }
    }

    /**
     * TRANSAKCJA: wiersz w bazie i pliki na dysku zapisują się razem - albo wszystko, albo nic.
     * Gdy coś się nie uda (np. wyzwalacz odrzuci 6. pętlę Startera), baza się cofa, a pliki kasujemy. Zwraca false.
     *
     * @param callable(): void $saveRow zapis wiersza przez repozytorium
     * @param array<string, string> $files pole formularza => ścieżka z checkFile()
     */
    protected function saveWithFiles(Repository $repository, callable $saveRow, array $files): bool
    {
        try {
            $repository->transaction(function () use ($saveRow, $files): void {
                $saveRow();

                foreach ($files as $field => $path) {
                    $this->uploadService->move($_FILES[$field], $path);
                }
            });

            return true;
        } catch (Throwable $exception) {
            foreach ($files as $path) {
                $this->uploadService->delete($path);
            }
            error_log('Upload failed: ' . $exception->getMessage());

            return false;
        }
    }
}
