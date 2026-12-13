<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use DateTimeInterface;
use JsonSerializable;
use LogicException;

/*
 Encja pętli - model domeny z AGENTS.md: plik audio + okładka + tytuł, gatunek, BPM i tonacja.
 Nowa pętla ma id = null; nadaje je PostgreSQL, a repozytorium ustawia je przez setId().
 $producer (nazwa autora) przychodzi z widoku loop_details - nowa, jeszcze niezapisana pętla go nie ma.
*/
final class Loop implements JsonSerializable
{
    // te same granice co CHECK loops_bpm_check w bazie
    public const MIN_BPM = 40;
    public const MAX_BPM = 300;
    public const MAX_TITLE_LENGTH = 150;
    public const MAX_DESCRIPTION_LENGTH = 1000;

    // dozwolone wartości w formularzu uploadu (serwer odrzuca wszystko spoza listy)
    public const GENRES = ['Trap', 'Drill', 'Boom Bap', 'R&B / Soul', 'Lo-fi', 'Synthwave', 'Acoustic', 'Other'];
    public const KEYS = [
        'C major', 'C minor', 'C# major', 'C# minor', 'D major', 'D minor',
        'Eb major', 'Eb minor', 'E major', 'E minor', 'F major', 'F minor',
        'F# major', 'F# minor', 'G major', 'G minor', 'Ab major', 'Ab minor',
        'A major', 'A minor', 'Bb major', 'Bb minor', 'B major', 'B minor',
    ];

    public function __construct(
        private ?int $id,
        private readonly int $userId,
        private readonly string $title,
        private readonly string $genre,
        private readonly int $bpm,
        private readonly string $musicalKey,
        private readonly string $audioPath,
        private readonly string $coverPath,
        private readonly ?string $description,
        private readonly ?string $producer = null,
        private readonly ?DateTimeImmutable $createdAt = null,
        private readonly ?DateTimeImmutable $updatedAt = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    // id ustawiamy tylko raz - po zapisie nowej pętli w bazie
    public function setId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('Loop already has an id.');
        }

        $this->id = $id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getProducer(): string
    {
        return $this->producer ?? '';
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function getBpm(): int
    {
        return $this->bpm;
    }

    public function getMusicalKey(): string
    {
        return $this->musicalKey;
    }

    // ścieżka w public/, np. /uploads/audio/3f2a....mp3 - działa jako adres URL
    public function getAudioPath(): string
    {
        return $this->audioPath;
    }

    public function getCoverPath(): string
    {
        return $this->coverPath;
    }

    // "mp3" albo "wav" - rozszerzenie nadaje UploadService na podstawie prawdziwego typu pliku
    public function getAudioFormat(): string
    {
        return strtolower(pathinfo($this->audioPath, PATHINFO_EXTENSION));
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // pola pętli w odpowiedzi API (json_encode) - nazwy w camelCase, niezależne od kolumn w bazie
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'producer' => $this->getProducer(),
            // link do publicznego profilu autora (/users/{id})
            'userId' => $this->userId,
            'genre' => $this->genre,
            'bpm' => $this->bpm,
            'key' => $this->musicalKey,
            // adresy plików dla karty na /loops (okładka i przycisk Play) - odsłuch i okładki są publiczne
            'audio' => $this->audioPath,
            'cover' => $this->coverPath,
            // mp3 albo wav - znaczek na karcie (Starter pobiera tylko MP3)
            'format' => $this->getAudioFormat(),
            'createdAt' => $this->createdAt?->format(DateTimeInterface::ATOM),
        ];
    }
}
