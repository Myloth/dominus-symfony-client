<?php

namespace App\Controller\Admin\Users;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/user/group', name: 'admin_users_group_')]
class GroupController extends AbstractController
{
    #[Route('/list', name: 'list', methods: ['GET'])]
    public function list(): Response
    {
        return $this->render('admin/user/group/list.html.twig', [
            'page_title' => 'Gestion des Groupes',
        ]);
    }
}
