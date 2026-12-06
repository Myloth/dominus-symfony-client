<?php

namespace App\Dto\Tags;

use Symfony\Component\Validator\Constraints as Assert;

class TagForm
{
    public ?int $id = null;

    public ?string $slug = '';

    #[Assert\NotBlank(message: 'Le nom du tag est obligatoire.')]
    public ?string $name = '';

    /**
     * @var list<string>
     */
    #[Assert\Count(min: 1, minMessage: 'Veuillez sélectionner au moins un type d\'entité.')]
    public array $entityTypes = [];

    public ?string $category = '';

    public static function fromTag(Tag $tag): self
    {
        $form = new self();
        $form->id = $tag->id;
        $form->slug = $tag->slug ?? '';
        $form->name = $tag->name ?? '';
        $form->entityTypes = array_values(array_filter(array_map(
            static fn (EntityType $entityType): ?string => $entityType->apiId,
            $tag->entityTypes
        )));
        $form->category = $tag->category ?? '';

        return $form;
    }
}
