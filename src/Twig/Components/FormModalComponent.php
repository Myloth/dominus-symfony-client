<?php

namespace App\Twig\Components;

use Symfony\Component\Form\FormError;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

abstract class FormModalComponent
{
    use DefaultActionTrait;
    use ComponentToolsTrait;
    use ComponentWithFormTrait;

    protected TranslatorInterface $translator;

    #[LiveProp(writable: true)]
    public bool $isModalOpen = false;

    #[Required]
    public function setTranslator(TranslatorInterface $translator): void
    {
        $this->translator = $translator;
    }

    abstract public function getTranslationDomain(): string;

    abstract public function getFormId(): ?int;

    abstract protected function resetFormData(): void;

    abstract protected function loadFormData(int $id): void;

    abstract protected function persistFormData(object $data): string;

    protected function trans(string $id, array $parameters = []): string
    {
        return $this->translator->trans($id, $parameters, $this->getTranslationDomain());
    }

    public function getModalDialogClass(): string
    {
        return '';
    }

    protected function getErrorTargetField(): string
    {
        return 'name';
    }

    #[LiveListener('openCreateModal')]
    public function openCreateModal(): void
    {
        $this->resetFormData();
        $this->resetForm();
        $this->isModalOpen = true;
    }

    #[LiveListener('openEditModal')]
    public function openEditModal(#[LiveArg] int $id): void
    {
        try {
            $this->loadFormData($id);
            $this->resetForm();
            $this->isModalOpen = true;
        } catch (\Throwable) {
            $this->emit('modalError', [
                'message' => $this->trans('messages.load_error'),
            ]);
        }
    }

    #[LiveAction]
    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->resetForm();
    }

    #[LiveAction]
    public function save(): void
    {
        $this->submitForm();

        try {
            /** @var object $data */
            $data = $this->getForm()->getData();
            $message = $this->persistFormData($data);

            $this->isModalOpen = false;
            $this->resetForm();
            $this->emit('modalSuccess', ['message' => $message]);
        } catch (HttpException $e) {
            if ($e->getStatusCode() === 422) {
                $errorMessage = $this->trans('messages.validation_error');
                $targetField = $this->getErrorTargetField();
                $form = $this->getForm();
                if ($form->has($targetField)) {
                    $form->get($targetField)->addError(new FormError($errorMessage));
                } else {
                    $form->addError(new FormError($errorMessage));
                }
                $this->formView = null;

                throw new UnprocessableEntityHttpException($errorMessage, $e);
            }

            $this->emit('modalError', [
                'message' => $this->trans('messages.save_error'),
            ]);
        } catch (\Throwable $e) {
            $this->emit('modalError', [
                'message' => $this->trans('messages.unexpected_error', ['%error%' => $e->getMessage()]),
            ]);
        }
    }
}
