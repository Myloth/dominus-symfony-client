<?php

namespace App\Twig\Components;

use App\Client\Tags\TagClient;
use App\Dto\SearchDtoInterface;
use App\Dto\Tags\EntityType;
use App\Dto\Tags\TagPaginatedResponse;
use App\Dto\Tags\TagSearch;
use App\Form\Search\Tags\TagSearchType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent('tag_admin', template: 'components/tag_admin.html.twig')]
class TagAdminComponent extends ListingComponent
{
    #[LiveProp(
        writable: ['page', 'itemsPerPage'],
        useSerializerForHydration: true,
        onUpdated: [
            'itemsPerPage' => 'resetPage',
        ],
    )]
    public TagSearch $search;

    /**
     * @var list<EntityType>|null
     */
    private ?array $cachedEntityTypes = null;

    public function __construct(
        private readonly TagClient $tagClient,
        private readonly FormFactoryInterface $formFactory,
    ) {
        $this->search = new TagSearch();
    }

    public function getTranslationDomain(): string
    {
        return 'tags';
    }

    public function getListingIcon(): string
    {
        return 'fa-solid:tags';
    }

    public function getContainerClass(): string
    {
        return 'tag-admin-container';
    }

    public function getPaginatedData(): TagPaginatedResponse
    {
        return $this->getTags();
    }

    protected function createSearch(): SearchDtoInterface
    {
        return new TagSearch();
    }

    protected function deleteItem(int $id): void
    {
        $this->tagClient->delete($id);
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->formFactory->create(TagSearchType::class, $this->search, [
            'entity_types' => $this->getAvailableEntityTypes(),
        ]);
    }

    public function getTags(): TagPaginatedResponse
    {
        try {
            return $this->tagClient->getPaginated($this->search);
        } catch (\Throwable) {
            return new TagPaginatedResponse([], 0, $this->search->page, $this->search->itemsPerPage);
        }
    }

    /**
     * @return list<EntityType>
     */
    public function getAvailableEntityTypes(): array
    {
        if ($this->cachedEntityTypes !== null) {
            return $this->cachedEntityTypes;
        }

        try {
            return $this->cachedEntityTypes = $this->tagClient->getEntityTypes();
        } catch (\Throwable) {
            return $this->cachedEntityTypes = [];
        }
    }
}
