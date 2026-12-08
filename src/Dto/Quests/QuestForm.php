<?php

namespace App\Dto\Quests;

class QuestForm
{
    public ?int $id = null;
    public string $name = '';
    public string $minGuildLevel = '';
    public string $preReqQuest = '';
    public string $event = '';
    public string $objectives = '';

    /**
     * @var list<string>
     */
    public array $tags = [];

    public static function fromQuest(Quest $quest): self
    {
        $form = new self();
        $form->id = $quest->id;
        $form->name = $quest->name ?? '';
        $form->minGuildLevel = $quest->minGuildLevel !== null ? (string) $quest->minGuildLevel : '';
        $form->preReqQuest = $quest->getPreReqQuestIri() ?? '';
        $form->event = $quest->getEventIri() ?? '';
        $form->objectives = $quest->getFormattedObjectives();
        $form->tags = $quest->getTagIris();

        return $form;
    }
}
