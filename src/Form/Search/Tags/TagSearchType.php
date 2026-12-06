<?php

namespace App\Form\Search\Tags;

use App\Dto\Tags\EntityType;
use App\Dto\Tags\TagSearch;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TagSearchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<EntityType> $entityTypes */
        $entityTypes = $options['entity_types'];
        $entityTypeChoices = [];
        foreach ($entityTypes as $entityType) {
            if ($entityType->slug !== null) {
                $label = sprintf('%s (%s)', $entityType->name ?? $entityType->slug, $entityType->slug);
                $entityTypeChoices[$label] = $entityType->slug;
            }
        }

        $builder
            ->add('name', TextType::class, [
                'label' => 'listing.filters.name',
                'required' => false,
                'empty_data' => '',
                'row_attr' => ['class' => 'filter-field'],
                'attr' => [
                    'placeholder' => 'listing.filters.name_placeholder',
                    'data-model' => 'debounce(250)|tag_search.name',
                ],
            ])
            ->add('slug', TextType::class, [
                'label' => 'listing.filters.slug',
                'required' => false,
                'empty_data' => '',
                'row_attr' => ['class' => 'filter-field'],
                'attr' => [
                    'placeholder' => 'listing.filters.slug_placeholder',
                    'data-model' => 'debounce(250)|tag_search.slug',
                ],
            ])
            ->add('entityType', ChoiceType::class, [
                'label' => 'listing.filters.entityType',
                'required' => false,
                'empty_data' => '',
                'placeholder' => 'listing.filters.all_types',
                'row_attr' => ['class' => 'filter-field'],
                'choices' => $entityTypeChoices,
                'choice_translation_domain' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TagSearch::class,
            'entity_types' => [],
            'csrf_protection' => false,
            'translation_domain' => 'tags',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'tag_search';
    }
}
