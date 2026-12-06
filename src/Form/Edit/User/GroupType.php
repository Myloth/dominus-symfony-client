<?php

namespace App\Form\Edit\User;

use App\Dto\Users\GroupForm;
use App\Dto\Users\Role;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

class GroupType extends AbstractType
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
                'label' => 'form.name',
                'required' => true,
                'empty_data' => '',
                'attr' => [
                    'placeholder' => 'form.name_placeholder',
                    'autofocus' => true,
                ],
            ])
            ->add('roles', ChoiceType::class, [
                'label' => 'form.roles',
                'choices' => $roleChoices,
                'choice_translation_domain' => false,
                'multiple' => true,
                'required' => false,
                'help' => 'form.roles_help',
                'attr' => [
                    'data-controller' => 'tom-select',
                    'data-tom-select-placeholder-value' => $this->translator->trans('form.roles_placeholder', [], 'groups'),
                    'data-model' => 'norender|*',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => GroupForm::class,
            'roles' => [],
            'csrf_protection' => false,
            'translation_domain' => 'groups',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'group_edit';
    }
}
