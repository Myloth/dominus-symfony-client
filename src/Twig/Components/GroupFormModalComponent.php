<?php

namespace App\Twig\Components;

use App\Client\Users\GroupClient;
use App\Client\Users\RoleClient;
use App\Dto\Users\GroupForm;
use App\Dto\Users\Role;
use App\Form\Edit\User\GroupType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent('group_form_modal', template: 'components/group_form_modal.html.twig')]
class GroupFormModalComponent extends FormModalComponent
{
    #[LiveProp(useSerializerForHydration: true)]
    public ?GroupForm $initialFormData = null;

    /**
     * @var list<Role>|null
     */
    private ?array $cachedRoles = null;

    public function __construct(
        private readonly GroupClient $groupClient,
        private readonly RoleClient $roleClient,
        private readonly FormFactoryInterface $formFactory,
    ) {
        $this->initialFormData = new GroupForm();
    }

    public function getTranslationDomain(): string
    {
        return 'groups';
    }

    public function getFormId(): ?int
    {
        return $this->initialFormData?->id;
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->formFactory->create(
            GroupType::class,
            $this->initialFormData ?? new GroupForm(),
            ['roles' => $this->getAvailableRoles()]
        );
    }

    protected function resetFormData(): void
    {
        $this->initialFormData = new GroupForm();
    }

    protected function loadFormData(int $id): void
    {
        $group = $this->groupClient->get($id);
        $this->initialFormData = GroupForm::fromGroup($group);
    }

    protected function persistFormData(object $data): string
    {
        \assert($data instanceof GroupForm);
        $name = trim((string) $data->name);

        if ($data->id !== null) {
            $this->groupClient->update($data->id, $data);

            return $this->trans('messages.updated', ['%name%' => $name]);
        }

        $this->groupClient->create($data);

        return $this->trans('messages.created', ['%name%' => $name]);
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
