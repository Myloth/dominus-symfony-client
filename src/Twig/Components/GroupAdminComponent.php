<?php

namespace App\Twig\Components;

use App\Client\Users\GroupClient;
use App\Client\Users\RoleClient;
use App\Dto\SearchDtoInterface;
use App\Dto\Users\GroupPaginatedResponse;
use App\Dto\Users\GroupSearch;
use App\Dto\Users\Role;
use App\Form\Search\User\GroupSearchType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent('group_admin', template: 'components/group_admin.html.twig')]
class GroupAdminComponent extends ListingComponent
{
    #[LiveProp(
        writable: ['page', 'itemsPerPage'],
        useSerializerForHydration: true,
        onUpdated: [
            'itemsPerPage' => 'resetPage',
        ],
    )]
    public GroupSearch $search;

    /**
     * @var list<Role>|null
     */
    private ?array $cachedRoles = null;

    public function __construct(
        private readonly GroupClient $groupClient,
        private readonly RoleClient $roleClient,
        private readonly FormFactoryInterface $formFactory,
    ) {
        $this->search = new GroupSearch();
    }

    public function getTranslationDomain(): string
    {
        return 'groups';
    }

    public function getListingIcon(): string
    {
        return 'fa-solid:user-shield';
    }

    public function getContainerClass(): string
    {
        return 'group-admin-container';
    }

    public function getPaginatedData(): GroupPaginatedResponse
    {
        return $this->getGroups();
    }

    protected function createSearch(): SearchDtoInterface
    {
        return new GroupSearch();
    }

    protected function deleteItem(int $id): void
    {
        $this->groupClient->delete($id);
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->formFactory->create(GroupSearchType::class, $this->search, [
            'roles' => $this->getAvailableRoles(),
        ]);
    }

    public function getGroups(): GroupPaginatedResponse
    {
        try {
            return $this->groupClient->getPaginated($this->search);
        } catch (\Throwable) {
            return new GroupPaginatedResponse([], 0, $this->search->page, $this->search->itemsPerPage);
        }
    }

    /**
     * @return list<Role>
     */
    public function getAvailableRoles(): array
    {
        if ($this->cachedRoles !== null) {
            return $this->cachedRoles;
        }

        try {
            return $this->cachedRoles = $this->roleClient->getAll() ?? [];
        } catch (\Throwable) {
            return $this->cachedRoles = [];
        }
    }
}
