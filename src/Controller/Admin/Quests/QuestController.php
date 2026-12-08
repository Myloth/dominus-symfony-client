<?php

namespace App\Controller\Admin\Quests;

use App\Client\Quests\QuestClient;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/quests', name: 'admin_quests_')]
class QuestController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): Response
    {
        return $this->render('admin/quests/index.html.twig', [
            'page_title' => 'Gestion des Quêtes',
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET'])]
    public function new(): Response
    {
        return $this->render('admin/quests/edit.html.twig', [
            'page_title' => 'Créer une quête',
            'questId' => null,
            'quest' => null,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function edit(int $id, QuestClient $questClient): Response
    {
        try {
            $quest = $questClient->get($id);
        } catch (\Throwable) {
            $this->addFlash('danger', 'Impossible de charger la quête sélectionnée.');

            return $this->redirectToRoute('admin_quests_list');
        }

        return $this->render('admin/quests/edit.html.twig', [
            'page_title' => sprintf('Modifier la quête : %s', $quest->name ?? '#' . $id),
            'questId' => $id,
            'quest' => $quest,
        ]);
    }
}
