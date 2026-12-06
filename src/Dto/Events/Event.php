<?php

namespace App\Dto\Events;

use Symfony\Component\Serializer\Annotation\SerializedName;

class Event
{
    #[SerializedName('@id')]
    public ?string $apiId = null;

    public ?int $id = null;

    public ?string $name = null;

    public ?\DateTimeImmutable $startDate = null;

    public ?\DateTimeImmutable $endDate = null;

    public bool $active = false;

    public ?string $description = null;

    public ?\DateTimeImmutable $createdAt = null;

    /**
     * @var list<string>
     */
    public array $tags = [];

    /**
     * @var list<string>
     */
    public array $quests = [];

    public function getFormattedStartDate(): string
    {
        return $this->startDate?->format('d/m/Y H:i') ?? '-';
    }

    public function getFormattedEndDate(): string
    {
        return $this->endDate?->format('d/m/Y H:i') ?? '-';
    }

    public function getFormattedCreatedAt(): string
    {
        return $this->createdAt?->format('d/m/Y H:i') ?? '-';
    }

    public function getShortDescription(int $maxLength = 80): string
    {
        if ($this->description === null || trim($this->description) === '') {
            return '-';
        }

        $text = trim($this->description);

        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        return mb_substr($text, 0, $maxLength) . '…';
    }
}
