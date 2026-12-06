<?php

namespace App\Form\Edit\Tags;

use App\Dto\Tags\EntityType;
use App\Dto\Tags\TagForm;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

class TagType extends AbstractType
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<EntityType> $entityTypes */
        $entityTypes = $options['entity_types'];
        $entityTypeChoices = [];
        foreach ($entityTypes as $entityType) {
            if ($entityType->apiId !== null) {
                $label = sprintf('%s (%s)', $entityType->name ?? $entityType->slug, $entityType->slug);
                $entityTypeChoices[$label] = $entityType->apiId;
            }
        }

        /** @var TagForm|null $data */
        $data = $builder->getData();
        $hasExistingSlug = $data !== null && $data->id !== null && $data->slug !== null && $data->slug !== '';

        $builder
            ->add('name', TextType::class, [
                'label' => 'form.name',
                'required' => true,
                'empty_data' => '',
                'help' => $hasExistingSlug ? 'form.slug_auto_edit_help' : 'form.slug_auto_create_help',
                'help_translation_parameters' => $hasExistingSlug
                    ? ['%slug%' => htmlspecialchars((string) $data->slug, \ENT_QUOTES)]
                    : [],
                'help_html' => true,
                'attr' => [
                    'placeholder' => 'form.name_placeholder',
                    'autofocus' => true,
                ],
            ])
            ->add('entityTypes', ChoiceType::class, [
                'label' => 'form.entityType',
                'choices' => $entityTypeChoices,
                'choice_translation_domain' => false,
                'multiple' => true,
                'required' => true,
                'help' => 'form.entityType_help',
                'attr' => [
                    'data-controller' => 'tom-select',
                    'data-tom-select-placeholder-value' => $this->translator->trans('form.entityType_placeholder', [], 'tags'),
                    'data-model' => 'norender|*',
                ],
            ])
            ->add('category', TextType::class, [
                'label' => 'form.category',
                'label_attr' => ['data-optional' => 'form.category_optional'],
                'required' => false,
                'empty_data' => '',
                'help' => 'form.category_hint',
                'attr' => [
                    'placeholder' => 'form.category_placeholder',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TagForm::class,
            'entity_types' => [],
            'csrf_protection' => false,
            'translation_domain' => 'tags',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'tag_edit';
    }
}
