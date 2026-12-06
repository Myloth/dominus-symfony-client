<?php

namespace App\Dto\Events;

use App\Dto\SearchDtoInterface;
use Symfony\Component\Serializer\Attribute\Ignore;

class EventSearch implements SearchDtoInterface
{
    public ?string $name = '';
    public ?string $active = '';
    public ?string $period = '';
    public ?string $startDate = '';
    public ?string $endDate = '';
    public int $page = 1;
    public int $itemsPerPage = 10;

    #[Ignore]
    public function hasCustomFilters(): bool
    {
        return trim((string) $this->name) !== ''
            || (string) $this->active !== ''
            || trim((string) $this->period) !== ''
            || trim((string) $this->startDate) !== ''
            || trim((string) $this->endDate) !== '';
    }

    #[Ignore]
    public function getFilters(): array
    {
        $filters = [];

        if (trim((string) $this->name) !== '') {
            $filters['name'] = trim((string) $this->name);
        }

        if ((string) $this->active !== '') {
            $filters['active'] = ($this->active === '1' || $this->active === 'true') ? 'true' : 'false';
        }

        if (trim((string) $this->startDate) !== '') {
            $filters['startDate[after]'] = trim((string) $this->startDate);
        }

        if (trim((string) $this->endDate) !== '') {
            $filters['endDate[before]'] = trim((string) $this->endDate);
        }

        if (trim((string) $this->period) !== '') {
            $filters['period'] = trim((string) $this->period);
        }

        $filters['page'] = max(1, $this->page);
        $filters['itemsPerPage'] = max(1, $this->itemsPerPage);

        return $filters;
    }
}
