<?php

namespace App\Twig\Components;

use App\Dto\SearchDtoInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PreReRender;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * @property SearchDtoInterface $search
 */
abstract class ListingComponent
{
    use DefaultActionTrait;
    use ComponentToolsTrait;
    use ComponentWithFormTrait {
        submitFormOnRender as private traitSubmitFormOnRender;
    }

    protected TranslatorInterface $translator;

    /**
     * @var array{id: int, name: string}|null
     */
    #[LiveProp]
    public ?array $deletingItem = null;

    /**
     * @var array{type: string, message: string}|null
     */
    #[LiveProp]
    public ?array $flash = null;

    #[Required]
    public function setTranslator(TranslatorInterface $translator): void
    {
        $this->translator = $translator;
    }

    abstract public function getTranslationDomain(): string;

    abstract public function getPaginatedData(): object;

    abstract protected function createSearch(): SearchDtoInterface;

    abstract protected function deleteItem(int $id): void;

    protected function trans(string $id, array $parameters = []): string
    {
        return $this->translator->trans($id, $parameters, $this->getTranslationDomain());
    }

    public function getListingIcon(): string
    {
        return 'fa-solid:list';
    }

    public function getContainerClass(): string
    {
        return '';
    }

    #[PreReRender]
    public function submitFormOnRender(): void
    {
        $previousFilters = $this->getComparableFilters();

        $this->traitSubmitFormOnRender();

        if ($previousFilters !== $this->getComparableFilters()) {
            $this->resetPage();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getComparableFilters(): array
    {
        $filters = $this->search->getFilters();
        unset($filters['page'], $filters['itemsPerPage']);

        return $filters;
    }

    public function resetPage(): void
    {
        $this->search->page = 1;
    }

    public function hasActiveFilters(): bool
    {
        return method_exists($this->search, 'hasCustomFilters')
            ? $this->search->hasCustomFilters()
            : false;
    }

    #[LiveAction]
    public function setPage(#[LiveArg] int $page): void
    {
        $this->search->page = max(1, $page);
    }

    #[LiveAction]
    public function resetFilters(): void
    {
        $this->search = $this->createSearch();
        $this->resetForm();
        $this->dispatchBrowserEvent('listing:filters-reset');
    }

    #[LiveAction]
    public function openCreateModal(): void
    {
        $this->flash = null;
        $this->emit('openCreateModal');
    }

    #[LiveAction]
    public function openEditModal(#[LiveArg] int $id): void
    {
        $this->flash = null;
        $this->emit('openEditModal', ['id' => $id]);
    }

    #[LiveListener('modalSuccess')]
    public function onModalSuccess(#[LiveArg] string $message): void
    {
        $this->flash = [
            'type' => 'success',
            'message' => $message,
        ];
    }

    #[LiveListener('modalError')]
    public function onModalError(#[LiveArg] string $message): void
    {
        $this->flash = [
            'type' => 'danger',
            'message' => $message,
        ];
    }

    #[LiveAction]
    public function confirmDelete(#[LiveArg] int $id, #[LiveArg] string $name): void
    {
        $this->deletingItem = [
            'id' => $id,
            'name' => $name,
        ];
    }

    #[LiveAction]
    public function cancelDelete(): void
    {
        $this->deletingItem = null;
    }

    #[LiveAction]
    public function executeDelete(): void
    {
        if ($this->deletingItem === null) {
            return;
        }

        $id = $this->deletingItem['id'];
        $name = $this->deletingItem['name'];

        try {
            $this->deleteItem($id);
            $this->flash = [
                'type' => 'success',
                'message' => $this->trans('messages.deleted', ['%name%' => $name]),
            ];
        } catch (\Throwable $e) {
            $this->flash = [
                'type' => 'danger',
                'message' => $this->trans('messages.delete_error', [
                    '%name%' => $name,
                    '%error%' => $e->getMessage(),
                ]),
            ];
        } finally {
            $this->cancelDelete();
        }
    }

    #[LiveAction]
    public function dismissFlash(): void
    {
        $this->flash = null;
    }
}
