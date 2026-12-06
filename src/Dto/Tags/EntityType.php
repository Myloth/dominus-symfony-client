<?php

namespace App\Dto\Tags;

use Symfony\Component\Serializer\Annotation\SerializedName;

class EntityType
{
    #[SerializedName('@id')]
    public ?string $apiId = null;

    public ?int $id = null;

    public ?string $name = null;

    public ?string $slug = null;
}
