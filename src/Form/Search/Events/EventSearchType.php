<?php

namespace App\Form\Search\Events;

use App\Dto\Events\EventSearch;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EventSearchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'listing.filters.name',
                'required' => false,
                'empty_data' => '',
                'row_attr' => ['class' => 'filter-field'],
                'attr' => [
                    'placeholder' => 'listing.filters.name_placeholder',
                    'data-model' => 'debounce(250)|event_search.name',
                ],
            ])
            ->add('active', ChoiceType::class, [
                'label' => 'listing.filters.active',
                'required' => false,
                'empty_data' => '',
                'placeholder' => 'listing.filters.all_statuses',
                'row_attr' => ['class' => 'filter-field'],
                'choices' => [
                    'listing.filters.active_only' => '1',
                    'listing.filters.inactive_only' => '0',
                ],
            ])
            ->add('period', ChoiceType::class, [
                'label' => 'listing.filters.period',
                'required' => false,
                'empty_data' => '',
                'placeholder' => 'listing.filters.all_periods',
                'row_attr' => ['class' => 'filter-field'],
                'choices' => array_flip($options['periods']),
                'choice_translation_domain' => false,
            ])
            ->add('startDate', DateType::class, [
                'label' => 'listing.filters.startDate',
                'widget' => 'single_text',
                'input' => 'string',
                'required' => false,
                'empty_data' => '',
                'row_attr' => ['class' => 'filter-field'],
            ])
            ->add('endDate', DateType::class, [
                'label' => 'listing.filters.endDate',
                'widget' => 'single_text',
                'input' => 'string',
                'required' => false,
                'empty_data' => '',
                'row_attr' => ['class' => 'filter-field'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EventSearch::class,
            'periods' => [],
            'csrf_protection' => false,
            'translation_domain' => 'events',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'event_search';
    }
}
