<?php

namespace App\Form\Search\User;

use App\Dto\Users\Group;
use App\Dto\Users\UserSearch;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

class UserSearchType extends AbstractType
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<Group> $groups */
        $groups = $options['groups'];
        $groupChoices = [];
        foreach ($groups as $group) {
            if ($group->apiId !== null && $group->name !== null) {
                $groupChoices[$group->name] = $group->apiId;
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
                    'data-model' => 'debounce(250)|user_search.name',
                ],
            ])
            ->add('group', ChoiceType::class, [
                'label' => 'listing.filters.group',
                'required' => false,
                'multiple' => true,
                'choices' => $groupChoices,
                'choice_translation_domain' => false,
                'row_attr' => ['class' => 'filter-field'],
                'attr' => [
                    'data-controller' => 'tom-select',
                    'data-tom-select-placeholder-value' => $this->translator->trans('listing.filters.group_placeholder', [], 'users'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserSearch::class,
            'groups' => [],
            'csrf_protection' => false,
            'translation_domain' => 'users',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'user_search';
    }
}
