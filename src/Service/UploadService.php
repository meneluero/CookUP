<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\ValidationException;
use finfo;
use RuntimeException;

/*
 Pliki od użytkowników (audio pętli, okładki). Plik trafia do public/uploads/<folder>/ pod losową nazwą,
 a do bazy idzie tylko jego ścieżka. O typie decyduje zawartość pliku (finfo), a nie nazwa
 ani typ podany przez przeglądarkę - oba da się podrobić.
*/
final class UploadService
{
    // prawdziwy typ pliku (MIME z finfo) => rozszerzenie, pod którym go zapisujemy
    public const AUDIO_TYPES = [
        'audio/mpeg' => 'mp3',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/wave' => 'wav',
        'audio/vnd.wave' => 'wav',
    ];
    public const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public const MAX_AUDIO_BYTES = 15 * 1024 * 1024;
    public const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

    // $publicDir - katalog public/ aplikacji (ścieżki w bazie zaczynają się od /uploads/...)
    public function __construct(private readonly string $publicDir)
    {
    }

    /**
     * Sprawdza przesłany plik i zwraca ścieżkę, pod którą zapisze go move() (np. /uploads/audio/3f2a...mp3).
     * Zły plik = ValidationException z kluczem tekstu, np. upload.audio.type (przetłumaczy go kontroler).
     *
     * @param array<string, mixed>|null $file element tablicy $_FILES
     * @param array<string, string> $types MIME => rozszerzenie (AUDIO_TYPES albo IMAGE_TYPES)
     * @param string $field 'audio' albo 'cover' - którego pola formularza dotyczy komunikat
     */
    public function check(?array $file, array $types, int $maxBytes, string $folder, string $field): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new ValidationException('upload.' . $field . '.missing');
        }

        $tooBig = $error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE
            || ($error === UPLOAD_ERR_OK && (int) $file['size'] > $maxBytes);

        if ($tooBig) {
            throw new ValidationException('upload.' . $field . '.too_large', ['mb' => intdiv($maxBytes, 1024 * 1024)]);
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new ValidationException('upload.' . $field . '.failed');
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']) ?: '';
        $extensions = array_values(array_unique($types));
        $nameExtension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));

        // zawartość i rozszerzenie z nazwy muszą być z listy - np. skrypt PHP przemianowany na .png odpada
        if (!isset($types[$mimeType]) || !in_array($nameExtension === 'jpeg' ? 'jpg' : $nameExtension, $extensions, true)) {
            throw new ValidationException('upload.' . $field . '.type');
        }

        // losowa nazwa: nie da się zgadnąć adresu ani nadpisać cudzego pliku
        return '/uploads/' . $folder . '/' . bin2hex(random_bytes(16)) . '.' . $types[$mimeType];
    }

    /**
     * Przenosi plik z katalogu tymczasowego PHP pod ścieżkę z check().
     * move_uploaded_file() przyjmie tylko plik, który naprawdę przyszedł w formularzu.
     *
     * @param array<string, mixed> $file element tablicy $_FILES
     */
    public function move(array $file, string $path): void
    {
        $directory = dirname($this->fullPath($path));

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create upload directory ' . $directory);
        }

        if (!move_uploaded_file((string) $file['tmp_name'], $this->fullPath($path))) {
            throw new RuntimeException('Cannot save uploaded file ' . $path);
        }
    }

    // usuwa plik zapisany wcześniej przez move(); brak pliku to nie błąd
    public function delete(string $path): void
    {
        if (str_starts_with($path, '/uploads/') && !str_contains($path, '..') && is_file($this->fullPath($path))) {
            unlink($this->fullPath($path));
        }
    }

    public function fullPath(string $path): string
    {
        return $this->publicDir . $path;
    }
}
