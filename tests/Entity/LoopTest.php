<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Loop;
use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LoopTest extends TestCase
{
    #[DataProvider('audioPaths')]
    public function testAudioFormatComesFromFileExtension(string $audioPath, string $format): void
    {
        self::assertSame($format, self::loop(1, $audioPath)->getAudioFormat());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function audioPaths(): array
    {
        return [
            'MP3' => ['/uploads/audio/a.mp3', 'mp3'],
            'WAV in capital letters' => ['/uploads/audio/b.WAV', 'wav'],
        ];
    }

    public function testIdCanBeSetOnlyOnce(): void
    {
        $loop = self::loop(null);
        $loop->setId(7);

        self::assertSame(7, $loop->getId());

        $this->expectException(LogicException::class);
        $loop->setId(8);
    }

    // API (/api/loops) zwraca tylko te pola - bez opisu i bez danych konta autora (Security Bingo C5)
    public function testJsonHasOnlyPublicFields(): void
    {
        self::assertSame([
            'id' => 5,
            'title' => 'Tokyo Rain',
            'producer' => 'Demo Starter',
            'userId' => 9,
            'genre' => 'Lo-fi',
            'bpm' => 88,
            'key' => 'Eb major',
            'audio' => '/uploads/audio/a.mp3',
            'cover' => '/uploads/covers/c.png',
            'format' => 'mp3',
            'createdAt' => '2026-12-05T10:00:00+00:00',
        ], self::loop(5)->jsonSerialize());
    }

    private static function loop(?int $id, string $audioPath = '/uploads/audio/a.mp3'): Loop
    {
        return new Loop(
            $id,
            9,
            'Tokyo Rain',
            'Lo-fi',
            88,
            'Eb major',
            $audioPath,
            '/uploads/covers/c.png',
            'Opis pętli',
            'Demo Starter',
            new DateTimeImmutable('2026-12-05T10:00:00+00:00'),
        );
    }
}
