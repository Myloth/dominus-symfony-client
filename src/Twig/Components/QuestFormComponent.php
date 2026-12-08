<?php

namespace App\Twig\Components;

use App\Client\Events\EventClient;
use App\Client\Quests\QuestClient;
use App\Client\Tags\TagClient;
use App\Dto\Events\Event;
use App\Dto\Quests\Quest;
use App\Dto\Quests\QuestForm;
use App\Dto\Tags\Tag;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('quest_form', template: 'components/quest_form.html.twig')]
class QuestFormComponent extends AbstractController
{
    use DefaultActionTrait;

    #[LiveProp]
    public ?int $questId = null;

    #[LiveProp(
        writable: ['name', 'minGuildLevel', 'preReqQuest', 'event', 'objectives', 'tags'],
        useSerializerForHydration: true,
    )]
    public QuestForm $form;

    #[LiveProp(writable: true)]
    public string $activeTab = 'general';

    /**
     * @var array<string, string>
     */
    #[LiveProp]
    public array $validationErrors = [];

    /**
     * @var array{type: string, message: string}|null
     */
    #[LiveProp]
    public ?array $flash = null;

    public function __construct(
        private readonly QuestClient $questClient,
        private readonly EventClient $eventClient,
        private readonly TagClient $tagClient,
    ) {
        $this->form = new QuestForm();
    }

    public function mount(?int $questId = null, ?Quest $quest = null): void
    {
        if ($quest !== null) {
            $this->questId = $quest->id;
            $this->form = QuestForm::fromQuest($quest);
        } elseif ($questId !== null) {
            $this->questId = $questId;
            try {
                $loaded = $this->questClient->get($questId);
                $this->form = QuestForm::fromQuest($loaded);
            } catch (\Throwable) {
                $this->flash = [
                    'type' => 'danger',
                    'message' => 'Impossible de charger les données de la quête.',
                ];
            }
        } else {
            $this->questId = null;
            $this->form = new QuestForm();
        }

        $this->activeTab = 'general';
    }

    public function isEditMode(): bool
    {
        return $this->questId !== null;
    }

    /**
     * @return array<string, array{label: string, icon: string, ready: bool, title?: string, description?: string}>
     */
    public function getTabs(): array
    {
        $tabs = [
            'general' => [
                'label' => 'Général',
                'icon' => 'fa-solid:cog',
                'ready' => true,
            ],
        ];

        if ($this->isEditMode()) {
            $tabs['dialogues'] = [
                'label' => 'Dialogues',
                'icon' => 'fa-solid:info-circle',
                'ready' => false,
                'title' => 'Dialogues & Narration',
                'description' => 'Cet onglet permettra prochainement de configurer les dialogues de PNJ, le lore de déblocage et les étapes narratives de la quête.',
            ];
            $tabs['prerequisites'] = [
                'label' => 'Pré-requis',
                'icon' => 'fa-solid:lock',
                'ready' => false,
                'title' => 'Pré-requis avancés',
                'description' => 'Cet onglet permettra prochainement de gérer les conditions d\'accès détaillées (objets requis, réputation, quêtes préalables multiples, etc.).',
            ];
            $tabs['rewards'] = [
                'label' => 'Récompenses détaillées',
                'icon' => 'fa-solid:crown',
                'ready' => false,
                'title' => 'Récompenses détaillées',
                'description' => 'Cet onglet permettra prochainement d\'associer les récompenses de la quête (objets, expérience, monnaies, titres, bonus de guilde).',
            ];
        }

        return $tabs;
    }

    /**
     * @return list<Quest>
     */
    public function getAvailableParentQuests(): array
    {
        try {
            $quests = $this->questClient->getAll();

            return array_values(array_filter(
                $quests,
                fn (Quest $quest): bool => $quest->id !== null && $quest->id !== $this->questId
            ));
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<Event>
     */
    public function getAvailableEvents(): array
    {
        try {
            return $this->eventClient->getAll() ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<Tag>
     */
    public function getQuestTags(): array
    {
        try {
            return $this->tagClient->getByEntityType('quest');
        } catch (\Throwable) {
            return [];
        }
    }

    #[LiveAction]
    public function selectTab(#[LiveArg] string $tab): void
    {
        $availableTabs = $this->getTabs();
        $this->activeTab = isset($availableTabs[$tab]) ? $tab : 'general';
    }

    #[LiveAction]
    public function formatObjectives(): void
    {
        unset($this->validationErrors['objectives']);
        $raw = trim($this->form->objectives);

        if ($raw === '') {
            $this->form->objectives = "{\n    \n}";

            return;
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($decoded)) {
                $this->validationErrors['objectives'] = 'Les objectifs doivent représenter un objet ou un tableau JSON valide.';

                return;
            }

            $pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($pretty !== false) {
                $this->form->objectives = $pretty;
            }
        } catch (\JsonException $e) {
            $this->validationErrors['objectives'] = 'JSON invalide : ' . $e->getMessage();
        }
    }

    #[LiveAction]
    public function save(): ?Response
    {
        $this->validationErrors = [];
        $this->flash = null;

        $name = trim($this->form->name);
        $minGuildLevelStr = trim($this->form->minGuildLevel);
        $preReqQuest = trim($this->form->preReqQuest);
        $event = trim($this->form->event);
        $objectivesRaw = trim($this->form->objectives);

        if ($name === '') {
            $this->validationErrors['name'] = 'Le nom de la quête est obligatoire.';
        }

        $minGuildLevel = null;
        if ($minGuildLevelStr !== '') {
            if (!ctype_digit($minGuildLevelStr)) {
                $this->validationErrors['minGuildLevel'] = 'Le niveau de guilde requis doit être un nombre entier positif ou nul.';
            } else {
                $minGuildLevel = (int) $minGuildLevelStr;
            }
        }

        if ($this->questId !== null && $preReqQuest === '/quests/' . $this->questId) {
            $this->validationErrors['preReqQuest'] = 'Une quête ne peut pas être sa propre quête parente.';
        }

        $objectives = [];
        if ($objectivesRaw !== '') {
            try {
                $decoded = json_decode($objectivesRaw, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($decoded)) {
                    $this->validationErrors['objectives'] = 'Les objectifs doivent être un objet ou un tableau JSON valide.';
                } else {
                    $objectives = $decoded;
                }
            } catch (\JsonException $e) {
                $this->validationErrors['objectives'] = 'Format JSON invalide : ' . $e->getMessage();
            }
        }

        if (!empty($this->validationErrors)) {
            $this->activeTab = 'general';

            return null;
        }

        $quest = new Quest();
        $quest->name = $name;
        $quest->minGuildLevel = $minGuildLevel;
        $quest->preReqQuest = $preReqQuest !== '' ? $preReqQuest : null;
        $quest->event = $event !== '' ? $event : null;
        $quest->objectives = $objectives;
        $quest->tags = array_values(array_filter(
            $this->form->tags,
            static fn (string $iri): bool => trim($iri) !== ''
        ));

        try {
            if ($this->questId !== null) {
                $quest->id = $this->questId;
                $updated = $this->questClient->update($this->questId, $quest);
                $this->form = QuestForm::fromQuest($updated);
                $this->flash = [
                    'type' => 'success',
                    'message' => sprintf('La quête « %s » a été mise à jour avec succès.', $updated->name ?? $quest->name),
                ];

                return null;
            }

            $created = $this->questClient->create($quest);
            $this->addFlash(
                'success',
                sprintf(
                    'La quête « %s » a été créée avec succès. Vous pouvez désormais accéder aux autres onglets.',
                    $created->name ?? $quest->name
                )
            );

            if ($created->id !== null) {
                return $this->redirectToRoute('admin_quests_edit', ['id' => $created->id]);
            }

            return $this->redirectToRoute('admin_quests_list');
        } catch (HttpException $e) {
            if ($e->getStatusCode() === 422) {
                $this->validationErrors['name'] = 'Une erreur de validation est survenue (ce nom de quête existe peut-être déjà ou un champ est invalide).';
            } else {
                $this->flash = [
                    'type' => 'danger',
                    'message' => 'Une erreur est survenue lors de l\'enregistrement de la quête.',
                ];
            }
        } catch (\Throwable $e) {
            $this->flash = [
                'type' => 'danger',
                'message' => 'Une erreur inattendue est survenue : ' . $e->getMessage(),
            ];
        }

        return null;
    }

    #[LiveAction]
    public function dismissFlash(): void
    {
        $this->flash = null;
    }
}
