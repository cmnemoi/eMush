<?php

declare(strict_types=1);

namespace Mush\Player\Entity\Config;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Enum\ActionEnum;
use Mush\Disease\Entity\Config\DiseaseConfig;
use Mush\Equipment\Entity\Config\ItemConfig;
use Mush\Game\Entity\GameConfig;
use Mush\Game\Enum\CharacterEnum;
use Mush\MetaGame\Entity\Skin\Skin;
use Mush\RoomLog\Enum\LogParameterKeyEnum;
use Mush\Skill\Entity\SkillConfig;
use Mush\Skill\Entity\SkillConfigCollection;
use Mush\Status\Entity\Config\StatusConfig;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'character_config')]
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
    normalizationContext: ['groups' => ['character_config_read']],
    denormalizationContext: ['groups' => ['character_config_write']],
    paginationItemsPerPage: 25,
)]
#[ApiResource(
    uriTemplate: '/game_configs/{gameConfigId}/characters_configs',
    operations: [new GetCollection()],
    uriVariables: [
        'gameConfigId' => new Link(fromProperty: 'charactersConfig', fromClass: GameConfig::class),
    ],
    normalizationContext: ['groups' => ['character_config_read']],
    security: 'is_granted("ROLE_USER")',
)]
#[UniqueEntity(fields: ['name'], errorPath: 'name')]
class CharacterConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', length: 255, nullable: false)]
    #[Groups(['character_config_read', 'player_info_read'])]
    private int $id;

    #[ORM\Column(type: 'string', unique: true, nullable: false)]
    #[Groups(['character_config_read', 'character_config_write', 'player_info_read'])]
    private string $name;

    /** @var CharacterEnum::* */
    #[ORM\Column(type: 'string', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write', 'player_info_read'])]
    private string $characterName;

    #[ORM\ManyToMany(targetEntity: StatusConfig::class)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private Collection $initStatuses;

    #[ORM\ManyToMany(targetEntity: ActionConfig::class)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private Collection $actionConfigs;

    #[ORM\ManyToMany(targetEntity: SkillConfig::class)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private Collection $skillConfigs;

    #[ORM\ManyToMany(targetEntity: ItemConfig::class)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private Collection $startingItems;

    #[ORM\ManyToMany(targetEntity: DiseaseConfig::class)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private Collection $initDiseases;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $maxNumberPrivateChannel = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $maxHealthPoint = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $maxMoralPoint = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $maxActionPoint = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $maxMovementPoint = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $maxItemInInventory = 0;

    #[ORM\Column(type: 'integer', nullable: false, options: ['default' => 0])]
    private int $maxDiscoverablePlanets = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $initHealthPoint = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $initMoralPoint = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $initSatiety = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $initActionPoint = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['character_config_read', 'character_config_write'])]
    private int $initMovementPoint = 0;

    #[ORM\ManyToMany(targetEntity: Skin::class, mappedBy: 'characterConfig', cascade: ['REMOVE'], orphanRemoval: true)]
    private Collection $skins;

    public function __construct()
    {
        $this->initStatuses = new ArrayCollection();
        $this->actionConfigs = new ArrayCollection();
        $this->startingItems = new ArrayCollection();
        $this->initDiseases = new ArrayCollection();
        $this->skillConfigs = new ArrayCollection();
        $this->skins = new ArrayCollection();
    }

    public static function fromConfigData(array $data): self
    {
        $config = new self();
        $config
            ->setName($data['name'])
            ->setCharacterName($data['characterName'])
            ->setInitHealthPoint($data['initHealthPoint'])
            ->setInitMoralPoint($data['initMoralPoint'])
            ->setInitSatiety($data['initSatiety'])
            ->setInitActionPoint($data['initActionPoint'])
            ->setInitMovementPoint($data['initMovementPoint'])
            ->setMaxNumberPrivateChannel($data['maxNumberPrivateChannel'])
            ->setMaxHealthPoint($data['maxHealthPoint'])
            ->setMaxMoralPoint($data['maxMoralPoint'])
            ->setMaxActionPoint($data['maxActionPoint'])
            ->setMaxMovementPoint($data['maxMovementPoint'])
            ->setMaxItemInInventory($data['maxItemInInventory'])
            ->setMaxDiscoverablePlanets($data['maxDiscoverablePlanets']);

        return $config;
    }

    public function getId(): int
    {
        return $this->id;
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

    /**
     * @return CharacterEnum::*
     */
    public function getCharacterName(): string
    {
        return $this->characterName;
    }

    /**
     * @param CharacterEnum::* $characterName
     */
    public function setCharacterName(string $characterName): static
    {
        $this->characterName = $characterName;

        return $this;
    }

    public function getInitStatuses(): Collection
    {
        return $this->initStatuses;
    }

    /**
     * @param array<int, StatusConfig>|Collection<int, StatusConfig> $initStatuses
     */
    public function setInitStatuses(array|Collection $initStatuses): static
    {
        if (\is_array($initStatuses)) {
            $initStatuses = new ArrayCollection($initStatuses);
        }

        $this->initStatuses = $initStatuses;

        return $this;
    }

    public function hasInitStatus(string $statusName): bool
    {
        return !$this->initStatuses
            ->filter(static fn (StatusConfig $status) => $status->getStatusName() === $statusName)
            ->isEmpty();
    }

    public function getActionConfigs(): Collection
    {
        return $this->actionConfigs;
    }

    public function getActionByName(ActionEnum $name): ?ActionConfig
    {
        $actions = $this->actionConfigs->filter(static fn (ActionConfig $action) => $action->getActionName() === $name);

        return $actions->isEmpty() ? null : $actions->first();
    }

    /**
     * @param array<int, ActionConfig>|Collection<array-key, ActionConfig> $actionConfigs
     */
    public function setActionConfigs(array|Collection $actionConfigs): static
    {
        if (\is_array($actionConfigs)) {
            $actionConfigs = new ArrayCollection($actionConfigs);
        }

        $this->actionConfigs = $actionConfigs;

        return $this;
    }

    public function getSkillConfigs(): SkillConfigCollection
    {
        return new SkillConfigCollection($this->skillConfigs->toArray());
    }

    /**
     * @param array<int, SkillConfig>|Collection<int, SkillConfig> $skillConfigs
     */
    public function setSkillConfigs(array|Collection $skillConfigs): static
    {
        if (\is_array($skillConfigs)) {
            $skillConfigs = new ArrayCollection($skillConfigs);
        }

        $this->skillConfigs = $skillConfigs;

        return $this;
    }

    public function addSkillConfig(SkillConfig $skillConfig): static
    {
        $this->skillConfigs->add($skillConfig);

        return $this;
    }

    public function getStartingItems(): Collection
    {
        return $this->startingItems;
    }

    /**
     * @param array<int, ItemConfig>|Collection<int, ItemConfig> $items
     */
    public function setStartingItems(array|Collection $items): static
    {
        if (\is_array($items)) {
            $items = new ArrayCollection($items);
        }

        $this->startingItems = $items;

        return $this;
    }

    public function getInitDiseases(): Collection
    {
        return $this->initDiseases;
    }

    /**
     * @param array<int, DiseaseConfig>|Collection<int, DiseaseConfig> $initDiseases
     */
    public function setInitDiseases(array|Collection $initDiseases): static
    {
        if (\is_array($initDiseases)) {
            $initDiseases = new ArrayCollection($initDiseases);
        }

        $this->initDiseases = $initDiseases;

        return $this;
    }

    public function getInitHealthPoint(): int
    {
        return $this->initHealthPoint;
    }

    public function setInitHealthPoint(int $initHealthPoint): static
    {
        $this->initHealthPoint = $initHealthPoint;

        return $this;
    }

    public function getInitMoralPoint(): int
    {
        return $this->initMoralPoint;
    }

    public function setInitMoralPoint(int $initMoralPoint): static
    {
        $this->initMoralPoint = $initMoralPoint;

        return $this;
    }

    public function getInitSatiety(): int
    {
        return $this->initSatiety;
    }

    public function setInitSatiety(int $initSatiety): static
    {
        $this->initSatiety = $initSatiety;

        return $this;
    }

    public function getInitActionPoint(): int
    {
        return $this->initActionPoint;
    }

    public function setInitActionPoint(int $initActionPoint): static
    {
        $this->initActionPoint = $initActionPoint;

        return $this;
    }

    public function getInitMovementPoint(): int
    {
        return $this->initMovementPoint;
    }

    public function setInitMovementPoint(int $initMovementPoint): static
    {
        $this->initMovementPoint = $initMovementPoint;

        return $this;
    }

    public function getMaxNumberPrivateChannel(): int
    {
        return $this->maxNumberPrivateChannel;
    }

    public function setMaxNumberPrivateChannel(int $maxNumberPrivateChannel): static
    {
        $this->maxNumberPrivateChannel = $maxNumberPrivateChannel;

        return $this;
    }

    public function getMaxHealthPoint(): int
    {
        return $this->maxHealthPoint;
    }

    public function setMaxHealthPoint(int $maxHealthPoint): static
    {
        $this->maxHealthPoint = $maxHealthPoint;

        return $this;
    }

    public function getMaxMoralPoint(): int
    {
        return $this->maxMoralPoint;
    }

    public function setMaxMoralPoint(int $maxMoralPoint): static
    {
        $this->maxMoralPoint = $maxMoralPoint;

        return $this;
    }

    public function getMaxActionPoint(): int
    {
        return $this->maxActionPoint;
    }

    public function setMaxActionPoint(int $maxActionPoint): static
    {
        $this->maxActionPoint = $maxActionPoint;

        return $this;
    }

    public function getMaxMovementPoint(): int
    {
        return $this->maxMovementPoint;
    }

    public function setMaxMovementPoint(int $maxMovementPoint): static
    {
        $this->maxMovementPoint = $maxMovementPoint;

        return $this;
    }

    public function getMaxItemInInventory(): int
    {
        return $this->maxItemInInventory;
    }

    public function setMaxItemInInventory(int $maxItemInInventory): static
    {
        $this->maxItemInInventory = $maxItemInInventory;

        return $this;
    }

    public function getMaxDiscoverablePlanets(): int
    {
        return $this->maxDiscoverablePlanets;
    }

    public function setMaxDiscoverablePlanets(int $maxDiscoverablePlanets): static
    {
        $this->maxDiscoverablePlanets = $maxDiscoverablePlanets;

        return $this;
    }

    public function getSkins(): ArrayCollection
    {
        return new ArrayCollection($this->skins->toArray());
    }

    public function addSlot(Skin $skin): static
    {
        $this->skins->add($skin);

        return $this;
    }

    public function setSkins(ArrayCollection $skins): static
    {
        $this->skins = $skins;

        return $this;
    }

    public function getLogKey(): string
    {
        return LogParameterKeyEnum::CHARACTER;
    }
}
