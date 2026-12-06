<?php

namespace App\Form\Search\User;

use App\Dto\Users\GroupSearch;
use App\Dto\Users\Role;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

class GroupSearchType extends AbstractType
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<Role> $roles */
        $roles = $options['roles'];
        $roleChoices = [];
        foreach ($roles as $role) {
            if ($role->apiId !== null && $role->code !== null) {
                $roleChoices[$role->code] = $role->apiId;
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
                    'data-model' => 'debounce(250)|group_search.name',
                ],
            ])
            ->add('roles', ChoiceType::class, [
                'label' => 'listing.filters.roles',
                'required' => false,
                'multiple' => true,
                'choices' => $roleChoices,
                'choice_translation_domain' => false,
                'row_attr' => ['class' => 'filter-field'],
                'attr' => [
                    'data-controller' => 'tom-select',
                    'data-tom-select-placeholder-value' => $this->translator->trans('listing.filters.roles_placeholder', [], 'groups'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => GroupSearch::class,
            'roles' => [],
            'csrf_protection' => false,
            'translation_domain' => 'groups',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'group_search';
    }
}
