<?php

namespace App\Twig\Components;

use App\Client\Tags\TagClient;
use App\Dto\Tags\EntityType;
use App\Dto\Tags\TagForm;
use App\Form\Edit\Tags\TagType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent('tag_form_modal', template: 'components/tag_form_modal.html.twig')]
class TagFormModalComponent extends FormModalComponent
{
    #[LiveProp(useSerializerForHydration: true)]
    public ?TagForm $initialFormData = null;

    /**
     * @var list<EntityType>|null
     */
    private ?array $cachedEntityTypes = null;

    public function __construct(
        private readonly TagClient $tagClient,
        private readonly FormFactoryInterface $formFactory,
    ) {
        $this->initialFormData = new TagForm();
    }

    public function getTranslationDomain(): string
    {
        return 'tags';
    }

    public function getFormId(): ?int
    {
        return $this->initialFormData?->id;
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->formFactory->create(
            TagType::class,
            $this->initialFormData ?? new TagForm(),
            ['entity_types' => $this->getAvailableEntityTypes()]
        );
    }

    protected function resetFormData(): void
    {
        $this->initialFormData = new TagForm();
    }

    protected function loadFormData(int $id): void
    {
        $tag = $this->tagClient->get($id);
        $this->initialFormData = TagForm::fromTag($tag);
    }

    protected function persistFormData(object $data): string
    {
        \assert($data instanceof TagForm);
        $name = trim((string) $data->name);

        if ($data->id !== null) {
            $this->tagClient->update($data->id, $data);

            return $this->trans('messages.updated', ['%name%' => $name]);
        }

        $this->tagClient->create($data);

        return $this->trans('messages.created', ['%name%' => $name]);
    }

    /**
     * @return list<EntityType>
     */
    public function getAvailableEntityTypes(): array
    {
        if ($this->cachedEntityTypes !== null) {
            return $this->cachedEntityTypes;
        }

        try {
            return $this->cachedEntityTypes = $this->tagClient->getEntityTypes();
        } catch (\Throwable) {
            return $this->cachedEntityTypes = [];
        }
    }
}
