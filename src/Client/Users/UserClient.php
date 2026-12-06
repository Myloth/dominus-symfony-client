<?php

namespace App\Client\Users;

use App\Client\AbstractClient;
use App\Dto\Users\User;
use App\Dto\Users\UserPaginatedResponse;
use App\Dto\Users\UserSearch;

class UserClient extends AbstractClient
{
    public function getPaginated(UserSearch $search): UserPaginatedResponse
    {
        $result = $this->requestPaginatedSlice(
            'users',
            User::class,
            $search->getFilters(),
            $search->page,
            $search->itemsPerPage,
        );

        return new UserPaginatedResponse(
            items: $result['items'],
            totalItems: $result['totalItems'],
            page: $search->page,
            itemsPerPage: $search->itemsPerPage,
        );
    }

    /**
     * @return list<User>
     */
    public function getAll(): array
    {
        return $this->request('GET', 'users', User::class . '[]') ?? [];
    }

    /**
     * @return list<User>
     */
    public function find(UserSearch $userSearch): array
    {
        return $this->request('GET', 'users', User::class . '[]', ['query' => $userSearch->getFilters()]) ?? [];
    }

    public function findOne(int $id): User
    {
        return $this->request('GET', "/users/{$id}", User::class);
    }

    public function create(User $user): User
    {
        return $this->request('POST', 'users', User::class, ['body' => json_encode($user)]);
    }

    public function delete(int $id): void
    {
        $this->request('DELETE', "users/{$id}", null);
    }
}
