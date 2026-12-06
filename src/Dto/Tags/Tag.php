<?php

namespace App\Dto\Tags;

use Symfony\Component\Serializer\Annotation\SerializedName;

class Tag
{
    #[SerializedName('@id')]
    public ?string $apiId = null;

    public ?int $id = null;

    public ?string $name = null;

    public ?string $slug = null;

    /**
     * @var list<EntityType>
     */
    public array $entityTypes = [];

    public ?string $category = null;

    public ?\DateTimeImmutable $createdAt = null;

    public function getFormattedCreatedAt(): string
    {
        return $this->createdAt?->format('d/m/Y H:i') ?? '-';
    }

    public function hasEntityTypeSlug(string $slug): bool
    {
        foreach ($this->entityTypes as $entityType) {
            if ($entityType->slug === $slug) {
                return true;
            }
        }

        return false;
    }
}
