<?php

namespace App\Controller\Admin\Users;

use App\Client\Users\GroupClient;
use App\Client\Users\UserClient;
use App\Controller\Admin\CrudController;
use App\Form\Edit\User\UserType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('admin/user', name: 'admin_users_')]
class UserController extends CrudController
{
    public function __construct(
        SerializerInterface $serializer,
        private readonly GroupClient $groupClient,
        private readonly UserClient $userClient
    ) {
        parent::__construct($serializer);
    }

    #[Route('/list', name: 'list', methods: ['GET'])]
    public function list(): Response
    {
        return $this->render('admin/user/user/list.html.twig', [
            'page_title' => 'Gestion des Utilisateurs',
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'], options: ['expose' => true])]
    #[Route('/edit/{id}', name: 'edit', methods: ['GET', 'POST'], options: ['expose' => true])]
    public function new(Request $request, ?int $id = null, UserClient $userClient): Response
    {
        $user = null === $id ? new User() : $userClient->findOne($id);
        $form = $this->buildForm(UserType::class, $this->generateFormOptions(), $user);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->userClient->create($form->getData());
            return new JsonResponse(['id' => $user->id]);
        }

        return $this->render('admin/user/user/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    private function generateFormOptions(): array
    {
        $formOptions = ['groups' => []];
        $groups = $this->groupClient->getAll();
        array_walk($groups, function ($value) use (&$formOptions) {
            $formOptions['groups'][$value->name] = $value->apiId;
        });

        return $formOptions;
    }
}
