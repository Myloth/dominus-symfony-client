<?php

namespace App\Form\Edit\Events;

use App\Dto\Events\EventForm;
use App\Dto\Tags\Tag;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

class EventType extends AbstractType
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<Tag> $availableTags */
        $availableTags = $options['available_tags'];
        $tagChoices = [];
        foreach ($availableTags as $tag) {
            if ($tag->apiId !== null) {
                $label = sprintf('%s (%s)', $tag->name ?? $tag->apiId, $tag->slug ?? '');
                $tagChoices[$label] = $tag->apiId;
            }
        }

        $builder
            ->add('name', TextType::class, [
                'label' => 'form.name',
                'required' => true,
                'empty_data' => '',
                'attr' => [
                    'placeholder' => 'form.name_placeholder',
                    'autofocus' => true,
                ],
            ])
            ->add('startDate', DateTimeType::class, [
                'label' => 'form.startDate',
                'label_attr' => ['data-optional' => 'form.optional'],
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ])
            ->add('endDate', DateTimeType::class, [
                'label' => 'form.endDate',
                'label_attr' => ['data-optional' => 'form.optional'],
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ])
            ->add('active', CheckboxType::class, [
                'label' => 'form.active',
                'required' => false,
                'help' => 'form.active_help',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'form.description',
                'label_attr' => ['data-optional' => 'form.optional'],
                'required' => false,
                'empty_data' => '',
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'form.description_placeholder',
                ],
            ])
            ->add('tags', ChoiceType::class, [
                'label' => 'form.tags',
                'label_attr' => ['data-optional' => 'form.tags_optional'],
                'choices' => $tagChoices,
                'choice_translation_domain' => false,
                'multiple' => true,
                'required' => false,
                'help' => 'form.tags_help',
                'attr' => [
                    'data-controller' => 'tom-select',
                    'data-tom-select-placeholder-value' => $this->translator->trans('form.tags_placeholder', [], 'events'),
                    'data-model' => 'norender|*',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EventForm::class,
            'available_tags' => [],
            'csrf_protection' => false,
            'translation_domain' => 'events',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'event_edit';
    }
}
