<?php

namespace App\Twig\Components;

use App\Client\Events\EventClient;
use App\Client\Tags\TagClient;
use App\Dto\Events\EventForm;
use App\Dto\Tags\Tag;
use App\Form\Edit\Events\EventType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent('event_form_modal', template: 'components/event_form_modal.html.twig')]
class EventFormModalComponent extends FormModalComponent
{
    #[LiveProp(useSerializerForHydration: true)]
    public ?EventForm $initialFormData = null;

    /**
     * @var list<Tag>|null
     */
    private ?array $cachedEventTags = null;

    public function __construct(
        private readonly EventClient $eventClient,
        private readonly TagClient $tagClient,
        private readonly FormFactoryInterface $formFactory,
    ) {
        $this->initialFormData = new EventForm();
    }

    public function getTranslationDomain(): string
    {
        return 'events';
    }

    public function getModalDialogClass(): string
    {
        return 'modal-event-dialog';
    }

    public function getFormId(): ?int
    {
        return $this->initialFormData?->id;
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->formFactory->create(
            EventType::class,
            $this->initialFormData ?? new EventForm(),
            ['available_tags' => $this->getEventTags()]
        );
    }

    protected function resetFormData(): void
    {
        $this->initialFormData = new EventForm();
    }

    protected function loadFormData(int $id): void
    {
        $event = $this->eventClient->get($id);
        $this->initialFormData = EventForm::fromEvent($event);
    }

    protected function persistFormData(object $data): string
    {
        \assert($data instanceof EventForm);
        $name = trim((string) $data->name);

        if ($data->id !== null) {
            $this->eventClient->update($data->id, $data);

            return $this->trans('messages.updated', ['%name%' => $name]);
        }

        $this->eventClient->create($data);

        return $this->trans('messages.created', ['%name%' => $name]);
    }

    /**
     * @return list<Tag>
     */
    public function getEventTags(): array
    {
        if ($this->cachedEventTags !== null) {
            return $this->cachedEventTags;
        }

        try {
            return $this->cachedEventTags = $this->tagClient->getByEntityType('event');
        } catch (\Throwable) {
            return $this->cachedEventTags = [];
        }
    }
}
