<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Exception\ValidationException;
use App\Service\UploadService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// check() rozpoznaje typ po zawartości pliku (finfo), więc wystarczą prawdziwe pliki tymczasowe zamiast formularza
final class UploadServiceTest extends TestCase
{
    // najmniejszy prawdziwy obraz PNG (1 x 1 piksel)
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private UploadService $uploads;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        $this->uploads = new UploadService(sys_get_temp_dir());
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function testAcceptsRealPngUnderRandomName(): void
    {
        $file = $this->upload(base64_decode(self::PNG), 'cover.png');

        $first = $this->checkCover($file);
        $second = $this->checkCover($file);

        self::assertMatchesRegularExpression('#^/uploads/covers/[0-9a-f]{32}\.png$#', $first);
        self::assertNotSame($first, $second);
    }

    public function testSavesWavUnderExtensionFromRealType(): void
    {
        $path = $this->uploads->check(
            $this->upload(self::wav(), 'beat.WAV'),
            UploadService::AUDIO_TYPES,
            UploadService::MAX_AUDIO_BYTES,
            'audio',
            'audio',
        );

        self::assertMatchesRegularExpression('#^/uploads/audio/[0-9a-f]{32}\.wav$#', $path);
    }

    #[DataProvider('invalidCovers')]
    public function testRejectsInvalidCover(?string $content, string $name, int $error, ?int $size, string $expectedKey): void
    {
        $file = $content === null ? null : $this->upload($content, $name, $error, $size);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($expectedKey);

        $this->checkCover($file);
    }

    /**
     * @return array<string, array{?string, string, int, ?int, string}>
     */
    public static function invalidCovers(): array
    {
        $png = base64_decode(self::PNG);

        return [
            'no file in the form' => [null, '', UPLOAD_ERR_OK, null, 'upload.cover.missing'],
            'empty file field' => ['', '', UPLOAD_ERR_NO_FILE, null, 'upload.cover.missing'],
            'larger than 2 MB' => [$png, 'cover.png', UPLOAD_ERR_OK, UploadService::MAX_IMAGE_BYTES + 1, 'upload.cover.too_large'],
            'over the PHP size limit' => ['', 'cover.png', UPLOAD_ERR_INI_SIZE, null, 'upload.cover.too_large'],
            'interrupted upload' => ['', 'cover.png', UPLOAD_ERR_PARTIAL, null, 'upload.cover.failed'],
            'PHP script named .png' => ['<?php echo "pwned";', 'cover.png', UPLOAD_ERR_OK, null, 'upload.cover.type'],
            'PNG named .gif' => [$png, 'cover.gif', UPLOAD_ERR_OK, null, 'upload.cover.type'],
            'PNG named .php' => [$png, 'cover.php', UPLOAD_ERR_OK, null, 'upload.cover.type'],
        ];
    }

    private function checkCover(?array $file): string
    {
        return $this->uploads->check($file, UploadService::IMAGE_TYPES, UploadService::MAX_IMAGE_BYTES, 'covers', 'cover');
    }

    /**
     * Plik tymczasowy w formacie elementu tablicy $_FILES.
     *
     * @return array{name: string, tmp_name: string, error: int, size: int}
     */
    private function upload(string $content, string $name, int $error = UPLOAD_ERR_OK, ?int $size = null): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'upload-test-');
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return ['name' => $name, 'tmp_name' => $path, 'error' => $error, 'size' => $size ?? strlen($content)];
    }

    // nagłówek pliku WAV (PCM, mono, 8 kHz) bez próbek - finfo rozpoznaje go jako audio/x-wav
    private static function wav(): string
    {
        return 'RIFF' . pack('V', 36) . 'WAVE'
            . 'fmt ' . pack('VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8)
            . 'data' . pack('V', 0);
    }
}
