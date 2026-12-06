<?php

namespace App\Twig\Components;

use App\Client\Events\EventClient;
use App\Client\Tags\TagClient;
use App\Dto\Events\EventPaginatedResponse;
use App\Dto\Events\EventSearch;
use App\Dto\SearchDtoInterface;
use App\Dto\Tags\Tag;
use App\Form\Search\Events\EventSearchType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent('event_admin', template: 'components/event_admin.html.twig')]
class EventAdminComponent extends ListingComponent
{
    #[LiveProp(
        writable: ['page', 'itemsPerPage'],
        useSerializerForHydration: true,
        onUpdated: [
            'itemsPerPage' => 'resetPage',
        ],
    )]
    public EventSearch $search;

    /**
     * @var list<Tag>|null
     */
    private ?array $cachedEventTags = null;

    public function __construct(
        private readonly EventClient $eventClient,
        private readonly TagClient $tagClient,
        private readonly FormFactoryInterface $formFactory,
    ) {
        $this->search = new EventSearch();
    }

    public function getTranslationDomain(): string
    {
        return 'events';
    }

    public function getListingIcon(): string
    {
        return 'fa-solid:calendar-alt';
    }

    public function getContainerClass(): string
    {
        return 'event-admin-container';
    }

    public function getPaginatedData(): EventPaginatedResponse
    {
        return $this->getEvents();
    }

    protected function createSearch(): SearchDtoInterface
    {
        return new EventSearch();
    }

    protected function deleteItem(int $id): void
    {
        $this->eventClient->delete($id);
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->formFactory->create(EventSearchType::class, $this->search, [
            'periods' => $this->getAvailablePeriods(),
        ]);
    }

    public function getEvents(): EventPaginatedResponse
    {
        try {
            return $this->eventClient->getPaginated($this->search);
        } catch (\Throwable) {
            return new EventPaginatedResponse([], 0, $this->search->page, $this->search->itemsPerPage);
        }
    }

    /**
     * @return list<Tag>
     */
    public function getEventTags(): array
    {
        if ($this->cachedEventTags !== null) {
            return $this->cachedEventTags;
        }

        try {
            return $this->cachedEventTags = $this->tagClient->getByEntityType('event');
        } catch (\Throwable) {
            return $this->cachedEventTags = [];
        }
    }

    /**
     * @return array<string, Tag>
     */
    public function getEventTagsMap(): array
    {
        $map = [];
        foreach ($this->getEventTags() as $tag) {
            if ($tag->apiId !== null) {
                $map[$tag->apiId] = $tag;
            }
        }

        return $map;
    }

    /**
     * @return array<string, string>
     */
    public function getAvailablePeriods(): array
    {
        return [
            'ongoing' => $this->trans('listing.periods.ongoing'),
            'upcoming' => $this->trans('listing.periods.upcoming'),
            'past' => $this->trans('listing.periods.past'),
        ];
    }

    #[LiveAction]
    public function toggleActive(#[LiveArg] int $id, #[LiveArg] bool $currentState): void
    {
        $this->flash = null;

        try {
            $updated = $this->eventClient->updateActive($id, !$currentState);
            $translationKey = $updated->active ? 'messages.status_activated' : 'messages.status_deactivated';
            $this->flash = [
                'type' => 'success',
                'message' => $this->trans($translationKey, [
                    '%name%' => $updated->name ?? (string) $id,
                ]),
            ];
        } catch (\Throwable $e) {
            $this->flash = [
                'type' => 'danger',
                'message' => $this->trans('messages.status_error', [
                    '%error%' => $e->getMessage(),
                ]),
            ];
        }
    }
}
