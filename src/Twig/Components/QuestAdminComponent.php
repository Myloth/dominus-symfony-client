<?php

namespace App\Twig\Components;

use App\Client\Events\EventClient;
use App\Client\Quests\QuestClient;
use App\Client\Tags\TagClient;
use App\Dto\Events\Event;
use App\Dto\Quests\QuestPaginatedResponse;
use App\Dto\Quests\QuestSearch;
use App\Dto\Tags\Tag;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('quest_admin', template: 'components/quest_admin.html.twig')]
class QuestAdminComponent
{
    use DefaultActionTrait;

    #[LiveProp(
        writable: ['name', 'minGuildLevel', 'event', 'tag', 'page', 'itemsPerPage'],
        useSerializerForHydration: true,
        onUpdated: [
            'name' => 'resetPage',
            'minGuildLevel' => 'resetPage',
            'event' => 'resetPage',
            'tag' => 'resetPage',
            'itemsPerPage' => 'resetPage',
        ],
    )]
    public QuestSearch $search;

    /**
     * @var array{type: string, message: string}|null
     */
    #[LiveProp]
    public ?array $flash = null;

    public function __construct(
        private readonly QuestClient $questClient,
        private readonly EventClient $eventClient,
        private readonly TagClient $tagClient,
    ) {
        $this->search = new QuestSearch();
    }

    public function resetPage(): void
    {
        $this->search->page = 1;
    }

    public function hasActiveFilters(): bool
    {
        return $this->search->hasCustomFilters();
    }

    public function getQuests(): QuestPaginatedResponse
    {
        try {
            return $this->questClient->getPaginated($this->search);
        } catch (\Throwable) {
            return new QuestPaginatedResponse([], 0, $this->search->page, $this->search->itemsPerPage);
        }
    }

    /**
     * @return list<Event>
     */
    public function getAvailableEvents(): array
    {
        try {
            return $this->eventClient->getAll() ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, Event>
     */
    public function getEventsMap(): array
    {
        $map = [];
        foreach ($this->getAvailableEvents() as $event) {
            $iri = $event->apiId ?? ($event->id !== null ? '/events/' . $event->id : null);
            if ($iri !== null) {
                $map[$iri] = $event;
            }
            if ($event->id !== null) {
                $map[(string) $event->id] = $event;
            }
        }

        return $map;
    }

    /**
     * @return list<Tag>
     */
    public function getQuestTags(): array
    {
        try {
            return $this->tagClient->getByEntityType('quest');
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, Tag>
     */
    public function getQuestTagsMap(): array
    {
        $map = [];
        foreach ($this->getQuestTags() as $tag) {
            $iri = $tag->apiId ?? ($tag->id !== null ? '/tags/' . $tag->id : null);
            if ($iri !== null) {
                $map[$iri] = $tag;
            }
        }

        return $map;
    }

    #[LiveAction]
    public function setPage(#[LiveArg] int $page): void
    {
        $this->search->page = max(1, $page);
    }

    #[LiveAction]
    public function resetFilters(): void
    {
        $this->search = new QuestSearch();
    }

    #[LiveAction]
    public function dismissFlash(): void
    {
        $this->flash = null;
    }
}
