<?php

namespace App\Client\Users;

use App\Client\AbstractClient;
use App\Dto\Users\Group;
use App\Dto\Users\GroupForm;
use App\Dto\Users\GroupPaginatedResponse;
use App\Dto\Users\GroupSearch;

/**
 * Class GroupClient
 */
class GroupClient extends AbstractClient
{
    public function getPaginated(GroupSearch $search): GroupPaginatedResponse
    {
        $result = $this->requestPaginatedSlice(
            '/groups',
            Group::class,
            $search->getFilters(),
            $search->page,
            $search->itemsPerPage,
        );

        return new GroupPaginatedResponse(
            items: $result['items'],
            totalItems: $result['totalItems'],
            page: $search->page,
            itemsPerPage: $search->itemsPerPage,
        );
    }

    /**
     * @return list<Group>
     */
    public function find(GroupSearch $groupSearch): array
    {
        return $this->request('GET', '/groups', Group::class . '[]', ['query' => $groupSearch->getFilters()]) ?? [];
    }

    /**
     * @return list<Group>
     */
    public function getAll(): array
    {
        return $this->request('GET', '/groups', Group::class . '[]') ?? [];
    }

    public function get(int $id): Group
    {
        return $this->request('GET', "/groups/{$id}", Group::class);
    }

    public function create(GroupForm $group): ?Group
    {
        return $this->request('POST', '/groups', Group::class, [
            'json' => $this->buildPayload($group),
        ]);
    }

    public function update(int $id, GroupForm $group): Group
    {
        return $this->request('PATCH', "/groups/{$id}", Group::class, [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => $this->buildPayload($group),
        ]);
    }

    public function delete(int $id): void
    {
        $this->request('DELETE', "/groups/{$id}", null);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(GroupForm $group): array
    {
        return [
            'name' => trim((string) $group->name),
            'roles' => array_values($group->roles),
        ];
    }
}
