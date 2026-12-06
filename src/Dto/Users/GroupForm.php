<?php

namespace App\Dto\Users;

use Symfony\Component\Validator\Constraints as Assert;

class GroupForm
{
    public ?int $id = null;

    public ?string $slug = '';

    #[Assert\NotBlank(message: 'Le nom du groupe est obligatoire.')]
    public ?string $name = '';

    /**
     * @var list<string>
     */
    public array $roles = [];

    public static function fromGroup(Group $group): self
    {
        $form = new self();
        $form->id = $group->id;
        $form->slug = $group->slug ?? '';
        $form->name = $group->name ?? '';
        $form->roles = array_values(array_filter(array_map(
            static fn (Role $role): ?string => $role->apiId,
            $group->roles ?? []
        )));

        return $form;
    }
}
