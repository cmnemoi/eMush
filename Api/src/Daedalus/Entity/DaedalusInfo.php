<?php

declare(strict_types=1);

namespace Mush\Daedalus\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Mush\Exploration\Entity\ClosedExploration;
use Mush\Game\Entity\GameConfig;
use Mush\Game\Entity\LocalizationConfig;
use Mush\Game\Enum\GameStatusEnum;
use Mush\Player\Entity\ClosedPlayer;
use Mush\Player\Entity\Player;

#[ORM\Entity]
#[ORM\Table(name: 'daedalus_info')]
class DaedalusInfo
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', length: 255, nullable: false)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: GameConfig::class)]
    private GameConfig $gameConfig;

    #[ORM\OneToOne(inversedBy: 'daedalusInfo', targetEntity: Daedalus::class, cascade: ['ALL'])]
    private ?Daedalus $daedalus;

    #[ORM\OneToOne(inversedBy: 'daedalusInfo', targetEntity: ClosedDaedalus::class, cascade: ['ALL'])]
    private ClosedDaedalus $closedDaedalus;

    #[ORM\OneToOne(inversedBy: 'daedalusInfo', targetEntity: Neron::class, cascade: ['ALL'])]
    private Neron $neron;

    #[ORM\Column(type: 'string', nullable: false)]
    private string $gameStatus = GameStatusEnum::STANDBY;

    #[ORM\ManyToOne(targetEntity: LocalizationConfig::class)]
    private LocalizationConfig $localizationConfig;

    #[ORM\Column(type: 'string', unique: true, nullable: false)]
    private string $name = 'default';

    #[ORM\OneToMany(mappedBy: 'daedalusInfo', targetEntity: ClosedExploration::class)]
    private Collection $closedExplorations;

    #[ORM\Embedded(class: DaedalusStatistics::class)]
    private DaedalusStatistics $daedalusStatistics;

    #[ORM\Embedded(class: DaedalusProjectsStatistics::class)]
    private DaedalusProjectsStatistics $daedalusProjectsStatistics;

    #[ORM\Column(type: 'array', nullable: false, options : ['default' => 'a:0:{}'])]
    private array $titleHolders = [];

    #[ORM\Column(type: 'array', nullable: false, options : ['default' => 'a:0:{}'])]
    private array $funFacts = [];

    public function __construct(Daedalus $daedalus, GameConfig $gameConfig, LocalizationConfig $localizationConfig)
    {
        $this->daedalus = $daedalus;
        $this->gameConfig = $gameConfig;
        $this->localizationConfig = $localizationConfig;

        $daedalus->setDaedalusInfo($this);

        $this->closedDaedalus = new ClosedDaedalus();
        $this->closedDaedalus->setDaedalusInfo($this);

        $this->closedExplorations = new ArrayCollection();
        $this->daedalusStatistics = new DaedalusStatistics();
        $this->daedalusProjectsStatistics = new DaedalusProjectsStatistics();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function deleteDaedalus(): static
    {
        $this->daedalus = null;

        return $this;
    }

    public function getDaedalus(): ?Daedalus
    {
        return $this->daedalus;
    }

    public function getClosedDaedalus(): ClosedDaedalus
    {
        return $this->closedDaedalus;
    }

    public function setClosedDaedalus(ClosedDaedalus $closedDaedalus): static
    {
        $this->closedDaedalus = $closedDaedalus;

        return $this;
    }

    public function getGameConfig(): GameConfig
    {
        return $this->gameConfig;
    }

    public function setGameConfig(GameConfig $gameConfig): static
    {
        $this->gameConfig = $gameConfig;

        return $this;
    }

    public function getNeron(): Neron
    {
        return $this->neron;
    }

    public function setNeron(Neron $neron): static
    {
        $this->neron = $neron;
        $neron->setDaedalusInfo($this);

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

    public function getGameStatus(): string
    {
        return $this->gameStatus;
    }

    public function setGameStatus(string $gameStatus): static
    {
        $this->gameStatus = $gameStatus;

        return $this;
    }

    public function setDaedalusStatistics(DaedalusStatistics $daedalusStatistics): static
    {
        $this->daedalusStatistics = $daedalusStatistics;

        return $this;
    }

    public function setDaedalusProjectsStatistics(DaedalusProjectsStatistics $daedalusProjectsStatistics): static
    {
        $this->daedalusProjectsStatistics = $daedalusProjectsStatistics;

        return $this;
    }

    public function isDaedalusFinished(): bool
    {
        return $this->gameStatus === GameStatusEnum::FINISHED || $this->gameStatus === GameStatusEnum::CLOSED;
    }

    public function isDaedalusStarted(): bool
    {
        return $this->gameStatus === GameStatusEnum::CURRENT;
    }

    public function setLocalizationConfig(LocalizationConfig $localizationConfig): self
    {
        $this->localizationConfig = $localizationConfig;

        return $this;
    }

    public function getLocalizationConfig(): LocalizationConfig
    {
        return $this->localizationConfig;
    }

    public function getClosedExplorations(): ArrayCollection
    {
        return new ArrayCollection($this->closedExplorations->toArray());
    }

    public function addClosedExploration(ClosedExploration $closedExploration): self
    {
        if (!$this->closedExplorations->contains($closedExploration)) {
            $this->closedExplorations->add($closedExploration);
        }

        return $this;
    }

    public function getLanguage(): string
    {
        return $this->localizationConfig->getLanguage();
    }

    public function startDaedalus(): void
    {
        $this->gameStatus = GameStatusEnum::CURRENT;
    }

    public function getDaedalusStatistics(): DaedalusStatistics
    {
        return $this->daedalusStatistics;
    }

    public function getDaedalusProjectsStatistics(): DaedalusProjectsStatistics
    {
        return $this->daedalusProjectsStatistics;
    }

    public function getTitleHolders(?string $title = null): array
    {
        if (!$title) {
            return $this->titleHolders;
        }

        return $this->titleHolders[$title];
    }

    public function addTitleHolder(string $title, string $characterName): static
    {
        if (!isset($this->titleHolders[$title])) {
            $this->titleHolders[$title] = [$characterName];
        } elseif (array_last($this->titleHolders[$title]) !== $characterName) {
            $this->titleHolders[$title][] = $characterName;
        }

        return $this;
    }

    public function getFunFacts(): array
    {
        return $this->funFacts;
    }

    public function setFunFacts(array $funFacts): static
    {
        $this->funFacts = $funFacts;

        return $this;
    }

    public function hasAReport(): bool
    {
        $daedalus = $this->getDaedalus();
        if ($daedalus) {
            $players = $daedalus->getPlayers();
        } else {
            $players = $this->getClosedDaedalus()->getPlayers();
        }

        /** @var ClosedPlayer|Player $player */
        foreach ($players as $player) {
            $playerInfo = $player instanceof Player ? $player->getPlayerInfo() : $player->getPlayerInfo();
            if ($player->getUser()->getModerationSanctions()->isReportedForPlayer($playerInfo)) {
                return true;
            }
        }

        return false;
    }
}
