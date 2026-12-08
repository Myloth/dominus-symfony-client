<?php

namespace App\Dto\Quests;

use App\Dto\SearchDtoInterface;
use Symfony\Component\Serializer\Attribute\Ignore;

class QuestSearch implements SearchDtoInterface
{
    public string $name = '';
    public string $minGuildLevel = '';
    public string $event = '';
    public string $tag = '';
    public int $page = 1;
    public int $itemsPerPage = 10;

    #[Ignore]
    public function hasCustomFilters(): bool
    {
        return trim($this->name) !== ''
            || trim($this->minGuildLevel) !== ''
            || trim($this->event) !== ''
            || trim($this->tag) !== '';
    }

    #[Ignore]
    public function getFilters(): array
    {
        $filters = [];

        if (trim($this->name) !== '') {
            $filters['name'] = trim($this->name);
        }

        if (trim($this->event) !== '') {
            $filters['event.id'] = trim($this->event);
        }

        if (trim($this->tag) !== '') {
            $filters['tags.slug'] = trim($this->tag);
        }

        if (trim($this->minGuildLevel) !== '') {
            $filters['minGuildLevel'] = trim($this->minGuildLevel);
        }

        $filters['page'] = max(1, $this->page);
        $filters['itemsPerPage'] = max(1, $this->itemsPerPage);

        return $filters;
    }
}
