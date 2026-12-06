<?php

namespace App\Twig\Components;

use App\Client\Users\GroupClient;
use App\Client\Users\UserClient;
use App\Dto\SearchDtoInterface;
use App\Dto\Users\Group;
use App\Dto\Users\UserPaginatedResponse;
use App\Dto\Users\UserSearch;
use App\Form\Search\User\UserSearchType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent('user_admin', template: 'components/user_admin.html.twig')]
class UserAdminComponent extends ListingComponent
{
    #[LiveProp(
        writable: ['page', 'itemsPerPage'],
        useSerializerForHydration: true,
        onUpdated: [
            'itemsPerPage' => 'resetPage',
        ],
    )]
    public UserSearch $search;

    /**
     * @var list<Group>|null
     */
    private ?array $cachedGroups = null;

    public function __construct(
        private readonly UserClient $userClient,
        private readonly GroupClient $groupClient,
        private readonly FormFactoryInterface $formFactory,
    ) {
        $this->search = new UserSearch();
    }

    public function getTranslationDomain(): string
    {
        return 'users';
    }

    public function getListingIcon(): string
    {
        return 'fa-solid:users';
    }

    public function getContainerClass(): string
    {
        return 'user-admin-container';
    }

    public function getPaginatedData(): UserPaginatedResponse
    {
        return $this->getUsers();
    }

    protected function createSearch(): SearchDtoInterface
    {
        return new UserSearch();
    }

    protected function deleteItem(int $id): void
    {
        $this->userClient->delete($id);
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->formFactory->create(UserSearchType::class, $this->search, [
            'groups' => $this->getAvailableGroups(),
        ]);
    }

    public function getUsers(): UserPaginatedResponse
    {
        try {
            return $this->userClient->getPaginated($this->search);
        } catch (\Throwable) {
            return new UserPaginatedResponse([], 0, $this->search->page, $this->search->itemsPerPage);
        }
    }

    /**
     * @return list<Group>
     */
    public function getAvailableGroups(): array
    {
        if ($this->cachedGroups !== null) {
            return $this->cachedGroups;
        }

        try {
            return $this->cachedGroups = $this->groupClient->getAll();
        } catch (\Throwable) {
            return $this->cachedGroups = [];
        }
    }
}
