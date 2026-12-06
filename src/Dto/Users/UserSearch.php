<?php

namespace App\Dto\Users;

use App\Dto\SearchDtoInterface;
use Symfony\Component\Serializer\Attribute\Ignore;

class UserSearch implements SearchDtoInterface
{
    public ?string $name = '';

    /**
     * @var list<string>
     */
    public array $group = [];

    public int $page = 1;
    public int $itemsPerPage = 10;

    #[Ignore]
    public function hasCustomFilters(): bool
    {
        return trim((string) $this->name) !== ''
            || count($this->group) > 0;
    }

    #[Ignore]
    public function getFilters(): array
    {
        $filters = [];

        if (trim((string) $this->name) !== '') {
            $filters['name'] = trim((string) $this->name);
        }

        if ($this->group !== []) {
            $filters['group'] = $this->group;
        }

        $filters['page'] = max(1, $this->page);
        $filters['itemsPerPage'] = max(1, $this->itemsPerPage);

        return $filters;
    }
}
