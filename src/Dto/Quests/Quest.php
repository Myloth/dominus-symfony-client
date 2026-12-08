<?php

namespace App\Dto\Quests;

use Symfony\Component\Serializer\Annotation\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

class Quest
{
    #[SerializedName('@id')]
    public ?string $apiId = null;

    public ?int $id = null;

    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    public ?string $name = null;

    #[Assert\PositiveOrZero(message: 'Le niveau de guilde requis doit être positif ou nul.')]
    public ?int $minGuildLevel = null;

    public string|array|null $preReqQuest = null;

    public array $nextQuests = [];

    public string|array|null $event = null;

    public array $objectives = [];

    public array $rewards = [];

    public ?string $unlockLore = null;

    public ?\DateTimeImmutable $createdAt = null;

    public array $tags = [];

    public function getIri(): string
    {
        return $this->apiId ?? ($this->id !== null ? '/quests/' . $this->id : '');
    }

    public function getFormattedCreatedAt(): string
    {
        return $this->createdAt?->format('d/m/Y H:i') ?? '-';
    }

    public function getPreReqQuestIri(): ?string
    {
        if (is_string($this->preReqQuest)) {
            $trimmed = trim($this->preReqQuest);

            return $trimmed !== '' ? $trimmed : null;
        }

        if (is_array($this->preReqQuest)) {
            if (isset($this->preReqQuest['@id']) && is_string($this->preReqQuest['@id']) && $this->preReqQuest['@id'] !== '') {
                return $this->preReqQuest['@id'];
            }
            if (isset($this->preReqQuest['id'])) {
                return '/quests/' . $this->preReqQuest['id'];
            }
        }

        return null;
    }

    public function getEventIri(): ?string
    {
        if (is_string($this->event)) {
            $trimmed = trim($this->event);

            return $trimmed !== '' ? $trimmed : null;
        }

        if (is_array($this->event)) {
            if (isset($this->event['@id']) && is_string($this->event['@id']) && $this->event['@id'] !== '') {
                return $this->event['@id'];
            }
            if (isset($this->event['id'])) {
                return '/events/' . $this->event['id'];
            }
        }

        return null;
    }

    public function getEventId(): ?int
    {
        if (is_array($this->event) && isset($this->event['id'])) {
            return (int) $this->event['id'];
        }

        $iri = $this->getEventIri();
        if ($iri !== null && preg_match('#/events/(\d+)$#', $iri, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    public function getEventName(): ?string
    {
        if (is_array($this->event) && isset($this->event['name']) && is_string($this->event['name'])) {
            return $this->event['name'];
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function getTagIris(): array
    {
        $iris = [];

        foreach ($this->tags as $tag) {
            if (is_string($tag) && trim($tag) !== '') {
                $iris[] = trim($tag);
            } elseif (is_array($tag)) {
                if (isset($tag['@id']) && is_string($tag['@id']) && $tag['@id'] !== '') {
                    $iris[] = $tag['@id'];
                } elseif (isset($tag['id'])) {
                    $iris[] = '/tags/' . $tag['id'];
                }
            } elseif (is_object($tag)) {
                if (property_exists($tag, 'apiId') && is_string($tag->apiId) && $tag->apiId !== '') {
                    $iris[] = $tag->apiId;
                } elseif (property_exists($tag, 'id') && $tag->id !== null) {
                    $iris[] = '/tags/' . $tag->id;
                }
            }
        }

        return array_values(array_unique($iris));
    }

    public function getFormattedObjectives(): string
    {
        if (empty($this->objectives)) {
            return '';
        }

        $encoded = json_encode($this->objectives, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded !== false ? $encoded : '';
    }
}
