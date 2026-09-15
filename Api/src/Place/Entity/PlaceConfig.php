<?php

declare(strict_types=1);

namespace Mush\Place\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Mush\Daedalus\Entity\DaedalusConfig;
use Mush\MetaGame\Entity\Skin\Skin;
use Mush\Place\Enum\PlaceTypeEnum;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity()
 */
#[ApiResource(
    operations: [
        new GetCollection(
            security: 'is_granted("ROLE_ADMIN")',
            filters: ['default.search_filter', 'default.order_filter'],
        ),
        new Post(
            security: 'is_granted("ROLE_ADMIN")',
        ),
        new Get(
            security: 'is_granted("ROLE_ADMIN")',
        ),
        new Put(
            security: 'is_granted("ROLE_ADMIN")',
        ),
    ],
    normalizationContext: ['groups' => ['place_config_read']],
    denormalizationContext: ['groups' => ['place_config_write']],
    paginationItemsPerPage: 25,
)]
#[ApiResource(
    uriTemplate: '/daedalus_configs/{daedalusConfigId}/place_configs',
    operations: [new GetCollection()],
    uriVariables: [
        'daedalusConfigId' => new Link(fromProperty: 'placeConfigs', fromClass: DaedalusConfig::class),
    ],
    normalizationContext: ['groups' => ['place_config_read']],
    security: 'is_granted("ROLE_ADMIN")',
)]
#[UniqueEntity(fields: ['name'], errorPath: 'name')]
#[ORM\Entity]
class PlaceConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', length: 255, nullable: false)]
    #[Groups(['place_config_read'])]
    private int $id;

    #[ORM\Column(type: 'string', unique: true, nullable: false)]
    #[Groups(['place_config_read', 'place_config_write'])]
    private string $name;

    #[ORM\Column(type: 'string', nullable: false)]
    #[Groups(['place_config_read', 'place_config_write'])]
    private string $placeName;

    #[ORM\Column(type: 'string', nullable: false)]
    #[Groups(['place_config_read', 'place_config_write'])]
    private string $type = PlaceTypeEnum::ROOM;

    #[ORM\Column(type: 'array', nullable: false)]
    #[Groups(['place_config_read', 'place_config_write'])]
    private array $doors = [];

    #[ORM\Column(type: 'array', nullable: false)]
    #[Groups(['place_config_read', 'place_config_write'])]
    private array $items = [];

    #[ORM\Column(type: 'array', nullable: false)]
    #[Groups(['place_config_read', 'place_config_write'])]
    private array $equipments = [];

    #[ORM\ManyToMany(targetEntity: Skin::class, mappedBy: 'placeConfig', cascade: ['REMOVE'], orphanRemoval: true)]
    private Collection $skins;

    #[ORM\Column(type: 'array', nullable: false, options: ['default' => 'a:0:{}'])]
    private array $patrolShipNames = [];

    public function __construct()
    {
        $this->skins = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getPlaceName(): string
    {
        return $this->placeName;
    }

    public function setPlaceName(string $placeName): static
    {
        $this->placeName = $placeName;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function buildName(string $configName): static
    {
        $this->name = $this->placeName . '_' . $configName;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getDoors(): array
    {
        return $this->doors;
    }

    public function setDoors(array $doors): static
    {
        $this->doors = $doors;

        return $this;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function setItems(array $items): static
    {
        $this->items = $items;

        return $this;
    }

    public function getEquipments(): array
    {
        return $this->equipments;
    }

    public function setEquipments(array $equipments): static
    {
        $this->equipments = $equipments;

        return $this;
    }

    public function getPatrolShipNames(): array
    {
        return $this->patrolShipNames;
    }

    public function setPatrolShipNames(array $patrolShipNames): static
    {
        $this->patrolShipNames = $patrolShipNames;

        return $this;
    }

    public function getSkins(): ArrayCollection
    {
        return new ArrayCollection($this->skins->toArray());
    }

    public function addSkin(Skin $skin): static
    {
        $this->skins->add($skin);

        return $this;
    }

    public function setSkins(ArrayCollection $skins): static
    {
        $this->skins = $skins;

        return $this;
    }
}
