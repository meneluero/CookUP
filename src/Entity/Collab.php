<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use LogicException;

/*
 Collab - plik audio innego producenta dołączony do pętli, z decyzją autora pętli (model domeny z AGENTS.md).
 authorName, loopTitle i loopOwnerId przychodzą z widoku collab_details - nowy, niezapisany collab ich nie ma.
*/
final class Collab
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';

    // decyzje, które może podjąć autor pętli (z "pending" na jedną z nich)
    public const REVIEW_STATUSES = [self::STATUS_ACCEPTED, self::STATUS_REJECTED];

    public const MAX_MESSAGE_LENGTH = 500;

    public function __construct(
        private ?int $id,
        private readonly int $loopId,
        private readonly ?int $userId,
        private readonly string $audioPath,
        private readonly ?string $message,
        private readonly string $status = self::STATUS_PENDING,
        private readonly ?string $authorName = null,
        private readonly ?string $loopTitle = null,
        private readonly ?int $loopOwnerId = null,
        private readonly ?DateTimeImmutable $createdAt = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    // id ustawiamy tylko raz - po zapisie nowego collabu w bazie
    public function setId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('Collab already has an id.');
        }

        $this->id = $id;
    }

    public function getLoopId(): int
    {
        return $this->loopId;
    }

    // null, gdy autor usunął konto (ON DELETE SET NULL)
    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getAudioPath(): string
    {
        return $this->audioPath;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    // null, gdy autor usunął konto - etykietę "usunięte konto" w odpowiednim języku daje widok
    public function getAuthorName(): ?string
    {
        return $this->authorName;
    }

    public function getLoopTitle(): string
    {
        return $this->loopTitle ?? '';
    }

    public function getLoopOwnerId(): ?int
    {
        return $this->loopOwnerId;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }
}
