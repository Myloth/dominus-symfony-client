<?php

namespace App\Dto\Events;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class EventForm
{
    public ?int $id = null;

    #[Assert\NotBlank(message: 'Le nom de l\'événement est obligatoire.')]
    public ?string $name = '';

    public ?\DateTimeImmutable $startDate = null;

    public ?\DateTimeImmutable $endDate = null;

    public bool $active = false;

    public ?string $description = '';

    /**
     * @var list<string>
     */
    public array $tags = [];

    #[Assert\Callback]
    public function validateDates(ExecutionContextInterface $context): void
    {
        if ($this->startDate !== null && $this->endDate !== null && $this->endDate < $this->startDate) {
            $context->buildViolation('La date de fin doit être postérieure ou égale à la date de début.')
                ->atPath('endDate')
                ->addViolation();
        }
    }

    public static function fromEvent(Event $event): self
    {
        $form = new self();
        $form->id = $event->id;
        $form->name = $event->name ?? '';
        $form->startDate = $event->startDate;
        $form->endDate = $event->endDate;
        $form->active = $event->active;
        $form->description = $event->description ?? '';
        $form->tags = array_values($event->tags);

        return $form;
    }
}
