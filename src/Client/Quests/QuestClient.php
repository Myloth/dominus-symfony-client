<?php

namespace App\Client\Quests;

use App\Client\AbstractClient;
use App\Dto\Quests\Quest;
use App\Dto\Quests\QuestPaginatedResponse;
use App\Dto\Quests\QuestSearch;

class QuestClient extends AbstractClient
{
    public function getPaginated(QuestSearch $search): QuestPaginatedResponse
    {
        $query = $search->getFilters();
        $requiresLocalLevelFilter = trim($search->minGuildLevel) !== '';

        if ($requiresLocalLevelFilter) {
            $query['page'] = 1;
            $query['itemsPerPage'] = 100;
        }

        $result = $this->requestPaginated('GET', 'quests', Quest::class, [
            'query' => $query,
        ]);

        /** @var list<Quest> $items */
        $items = $result['items'];
        $totalItems = $result['totalItems'];

        if ($requiresLocalLevelFilter || $search->hasCustomFilters()) {
            $filtered = array_values(array_filter(
                $items,
                fn (Quest $quest): bool => $this->matchesSearch($quest, $search)
            ));

            if ($requiresLocalLevelFilter || count($filtered) !== count($items)) {
                $totalItems = count($filtered);
                $offset = (max(1, $search->page) - 1) * max(1, $search->itemsPerPage);
                $items = array_slice($filtered, $offset, max(1, $search->itemsPerPage));
            }
        }

        if (count($items) > $search->itemsPerPage) {
            $offset = (max(1, $search->page) - 1) * max(1, $search->itemsPerPage);
            $items = array_slice($items, $offset, max(1, $search->itemsPerPage));
        }

        return new QuestPaginatedResponse(
            items: $items,
            totalItems: $totalItems,
            page: $search->page,
            itemsPerPage: $search->itemsPerPage,
        );
    }

    /**
     * @return list<Quest>
     */
    public function getAll(): array
    {
        return $this->request('GET', 'quests', Quest::class . '[]', [
            'query' => [
                'itemsPerPage' => 100,
            ],
        ]) ?? [];
    }

    public function get(int $id): Quest
    {
        return $this->request('GET', "quests/{$id}", Quest::class);
    }

    public function create(Quest $quest): Quest
    {
        return $this->request('POST', 'quests', Quest::class, [
            'json' => $this->buildPayload($quest),
        ]);
    }

    public function update(int $id, Quest $quest): Quest
    {
        return $this->request('PATCH', "quests/{$id}", Quest::class, [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => $this->buildPayload($quest),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(Quest $quest): array
    {
        return [
            'name' => $quest->name !== null ? trim($quest->name) : '',
            'minGuildLevel' => $quest->minGuildLevel,
            'preReqQuest' => $quest->getPreReqQuestIri(),
            'event' => $quest->getEventIri(),
            'objectives' => $quest->objectives,
            'tags' => $quest->getTagIris(),
        ];
    }

    private function matchesSearch(Quest $quest, QuestSearch $search): bool
    {
        if (trim($search->name) !== '') {
            $needle = mb_strtolower(trim($search->name));
            $haystack = mb_strtolower($quest->name ?? '');
            if (!str_contains($haystack, $needle)) {
                return false;
            }
        }

        if (trim($search->minGuildLevel) !== '') {
            $expectedLevel = (int) trim($search->minGuildLevel);
            if ($quest->minGuildLevel === null || $quest->minGuildLevel !== $expectedLevel) {
                return false;
            }
        }

        if (trim($search->event) !== '') {
            $expectedEventId = (int) trim($search->event);
            if ($quest->getEventId() !== $expectedEventId) {
                return false;
            }
        }

        return true;
    }
}
