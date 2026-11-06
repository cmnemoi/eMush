<?php

declare(strict_types=1);

namespace Mush\Exploration\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Equipment\Enum\GearItemEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Exploration\Enum\PlanetSectorEnum;
use Mush\Exploration\Event\ExplorationEvent;
use Mush\Player\Entity\Collection\PlayerCollection;
use Mush\Player\Entity\Player;
use Mush\Skill\Enum\SkillEnum;
use Mush\Status\Enum\PlayerStatusEnum;

#[ORM\Entity]
class Exploration
{
    use TimestampableEntity;
    private const CYCLE_LENGTH = 18;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private int $id;

    #[ORM\OneToOne(targetEntity: ClosedExploration::class, inversedBy: 'exploration', cascade: ['persist'])]
    private ClosedExploration $closedExploration;

    #[ORM\OneToOne(targetEntity: Planet::class, cascade: ['persist'])]
    private Planet $planet;

    #[ORM\OneToMany(targetEntity: Player::class, mappedBy: 'exploration')]
    private Collection $explorators;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $numberOfSectionsToVisit = 0;

    #[ORM\Column(type: 'string', nullable: false)]
    private string $startPlaceName = '';

    #[ORM\Column(type: 'string', nullable: false)]
    private string $shipUsedName = '';

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $cycle = 0;

    #[ORM\Column(type: 'integer', nullable: false, options: ['default' => 0])]
    private int $startDay = 0;

    #[ORM\Column(type: 'integer', nullable: false, options: ['default' => 0])]
    private int $startCycle = 0;

    #[ORM\Column(type: 'boolean', nullable: false)]
    private bool $isChangingCycle = false;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private bool $isSabotaged = false;

    #[ORM\ManyToOne(targetEntity: PlanetSector::class)]
    private ?PlanetSector $nextSector;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTime $lastVisitAt = null;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private bool $ignoreNextSectorSelection = false;

    public function __construct(Planet $planet)
    {
        $this->planet = $planet;
        $planet->setExploration($this);

        $this->explorators = new ArrayCollection();

        $daedalus = $this->planet->getDaedalus();
        $this->startDay = $daedalus->getDay();
        $this->startCycle = $daedalus->getCycle();

        $this->closedExploration = new ClosedExploration($this);

        $daedalus->setExploration($this);
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getPlanet(): Planet
    {
        return $this->planet;
    }

    public function getExplorators(): PlayerCollection
    {
        return new PlayerCollection($this->explorators->toArray());
    }

    public function setExplorators(PlayerCollection $explorators): void
    {
        foreach ($explorators as $explorator) {
            $explorator->setExploration($this);
        }

        $this->explorators = $explorators;
    }

    public function getExploratorsWithoutSpacesuit(): PlayerCollection
    {
        return $this->getExplorators()->filter(
            static fn (Player $explorator) => !$explorator->hasOperationalEquipmentByName(GearItemEnum::SPACESUIT)
        );
    }

    public function getSpentTraitors(): PlayerCollection
    {
        return $this->getExplorators()->filter(
            static fn (Player $explorator) => $explorator->hasStatus(PlayerStatusEnum::HAS_USED_TRAITOR_THIS_EXPEDITION)
        );
    }

    /**
     * Return the number of explorators who has a skill to extend the exploration with +n steps.
     * Where n is the number of explorators with skills.
     * This method can be chained with more skills later.
     * E.G: Roland with Sprinter.
     */
    public function countSkillExtendingExploration(): int
    {
        return $this->getExplorators()
            ->getPlayersWithSkill(SkillEnum::SPRINTER)
            ->count();
    }

    /**
     * Returns active explorators : alive if there is oxygen on the planet, alive and with spacesuit otherwise.
     */
    public function getActiveExplorators(): PlayerCollection
    {
        if ($this->hasOxygen()) {
            return $this->getAliveExplorators();
        }

        return $this->getAliveExplorators()->filter(
            static fn (Player $explorator) => $explorator->hasOperationalEquipmentByName(GearItemEnum::SPACESUIT)
        );
    }

    public function hasOxygen(): bool
    {
        return $this->planet->hasSectorByName(PlanetSectorEnum::OXYGEN);
    }

    public function getOneActiveNotLostExplorator(): Player
    {
        $explorator = $this->getNotLostActiveExplorators()->first();
        if ($explorator instanceof Player) {
            return $explorator;
        }

        throw new \Exception('Should have at least one active explorer');
    }

    public function getAliveExplorators(): PlayerCollection
    {
        return $this->getExplorators()->filter(static fn (Player $explorator) => $explorator->isAlive());
    }

    public function getNotLostActiveExplorators(): PlayerCollection
    {
        return $this->getActiveExplorators()->filter(static fn (Player $explorator) => !$explorator->hasStatus(PlayerStatusEnum::LOST));
    }

    public function getNotLostAliveExplorators(): PlayerCollection
    {
        return $this->getAliveExplorators()->filter(static fn (Player $explorator) => !$explorator->hasStatus(PlayerStatusEnum::LOST));
    }

    public function getNotLostExplorators(): PlayerCollection
    {
        return $this->getExplorators()->filter(static fn (Player $explorator) => !$explorator->hasStatus(PlayerStatusEnum::LOST));
    }

    public function addExplorator(Player $explorator): void
    {
        $explorator->setExploration($this);
        $this->explorators->add($explorator);
    }

    public function getClosedExploration(): ClosedExploration
    {
        return $this->closedExploration;
    }

    public function getNumberOfSectionsToVisit(): int
    {
        return $this->numberOfSectionsToVisit;
    }

    public function setNumberOfSectionsToVisit(int $numberOfSectionsToVisit): void
    {
        $this->numberOfSectionsToVisit = $numberOfSectionsToVisit;
    }

    public function getStartPlaceName(): string
    {
        return $this->startPlaceName;
    }

    public function setStartPlaceName(string $startPlaceName): void
    {
        $this->startPlaceName = $startPlaceName;
    }

    public function getShipUsedName(): string
    {
        return $this->shipUsedName;
    }

    public function setShipUsedName(string $shipUsedName): void
    {
        $this->shipUsedName = $shipUsedName;
    }

    public function getCycle(): int
    {
        return $this->cycle;
    }

    public function incrementCycle(): void
    {
        ++$this->cycle;
    }

    public function getStartDay(): int
    {
        return $this->startDay;
    }

    public function setStartDay(int $startDay): void
    {
        $this->startDay = $startDay;
    }

    public function getStartCycle(): int
    {
        return $this->startCycle;
    }

    public function setStartCycle(int $startCycle): void
    {
        $this->startCycle = $startCycle;
    }

    public function isChangingCycle(): bool
    {
        return $this->isChangingCycle;
    }

    public function setIsChangingCycle(bool $isChangingCycle): void
    {
        $this->isChangingCycle = $isChangingCycle;
    }

    public function getNextSector(): ?PlanetSector
    {
        return $this->nextSector;
    }

    public function getNextSectorOrThrow(): PlanetSector
    {
        return $this->nextSector instanceof PlanetSector ? $this->nextSector : throw new \RuntimeException('Planet does not have a next sector');
    }

    public function setNextSector(?PlanetSector $planetSector): self
    {
        $this->nextSector = $planetSector;

        return $this;
    }

    public function isSabotaged(): bool
    {
        return $this->isSabotaged;
    }

    public function setIsSabotaged(bool $isSabotaged): void
    {
        $this->isSabotaged = $isSabotaged;
    }

    public function getDaedalus(): Daedalus
    {
        return $this->planet->getPlayer()->getDaedalus();
    }

    public function getCycleLength(): int
    {
        $cycleLength = (int) ($this->getDaedalus()->getDaedalusInfo()->getGameConfig()->getDaedalusConfig()->getCycleLength() / self::CYCLE_LENGTH);

        return max($cycleLength, 1);
    }

    public function isFinished(): bool
    {
        return $this->closedExploration->isExplorationFinished();
    }

    public function isAnyExploratorAlive(): bool
    {
        return $this->getExplorators()->getPlayerAlive()->count() > 0;
    }

    public function allExploratorsAreDeadOrLost(): bool
    {
        return $this
            ->getAliveExplorators()
            ->filter(static fn (Player $player) => $player->doesNotHaveStatus(PlayerStatusEnum::LOST))
            ->isEmpty();
    }

    public function hasAPilotAlive(): bool
    {
        return $this->getAliveExplorators()->filter(static fn (Player $player) => $player->hasSkill(SkillEnum::PILOT))->count() > 0;
    }

    public function getEstimatedDuration(): int
    {
        return $this->getCycleLength() * min($this->numberOfSectionsToVisit - $this->cycle, $this->planet->getUnvisitedSectors()->count());
    }

    public function hasAFunctionalDrill(): bool
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasOperationalEquipmentByName(ItemEnum::DRILL))->count() > 0;
    }

    public function hasAFunctionalCompass(): bool
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasEquipmentByName(ItemEnum::QUADRIMETRIC_COMPASS))->count() > 0;
    }

    public function hasAWhiteFlag(): bool
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasOperationalEquipmentByName(ItemEnum::WHITE_FLAG))->count() > 0;
    }

    public function hasAFunctionalBabelModule(): bool
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasOperationalEquipmentByName(ItemEnum::BABEL_MODULE))->count() > 0;
    }

    public function hasAFunctionalEcholocator(): bool
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasOperationalEquipmentByName(ItemEnum::ECHOLOCATOR))->count() > 0;
    }

    public function hasAFunctionalThermosensor(): bool
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasOperationalEquipmentByName(ItemEnum::THERMOSENSOR))->count() > 0;
    }

    public function hasACursedCompass(): bool
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasEquipmentByName(ItemEnum::EVIL_COMPASS))->count() > 0;
    }

    public function getNumberOfActiveSurvivalists(): int
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasSkill(SkillEnum::SURVIVALIST))->count();
    }

    public function getNumberOfChefsKnives(): int
    {
        $numberOfKnives = 0;
        foreach ($this->getNotLostActiveExplorators() as $explorer) {
            $numberOfKnives += $explorer->getOperationalEquipmentsByNames([ItemEnum::CHEFS_KNIFE])->count();
        }

        return $numberOfKnives;
    }

    public function getActiveNonSurvivalistExplorators(): PlayerCollection
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasSkill(SkillEnum::SURVIVALIST) === false);
    }

    public function getNumberOfActiveBotanists(): int
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasSkill(SkillEnum::BOTANIST))->count();
    }

    public function hasAnActiveDiplomat(): bool
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasSkill(SkillEnum::DIPLOMAT))->count() > 0;
    }

    public function hasAnActiveTracker(): bool
    {
        return $this->getNotLostActiveExplorators()->filter(static fn (Player $player) => $player->hasSkill(SkillEnum::TRACKER))->count() > 0;
    }

    public function hasATraitor(): bool
    {
        return $this->getAliveExplorators()->filter(static fn (Player $player) => $player->hasSkill(SkillEnum::TRAITOR))->count() > 0;
    }

    public function getTraitors(): PlayerCollection
    {
        return $this->getAliveExplorators()->getPlayersWithSkill(SkillEnum::TRAITOR);
    }

    public function getPlayersWhoCanSeeNextSector(): PlayerCollection
    {
        return $this->getAliveExplorators()->getPlayersWithAnySkill([SkillEnum::TRAITOR, SkillEnum::U_TURN]);
    }

    public function instantiateLastVisitAt(): \DateTime
    {
        $this->lastVisitAt = $this->getCreatedAt();

        if ($this->lastVisitAt === null) {
            throw new \RuntimeException('failed to instantiate lastVisitAt');
        }

        return $this->lastVisitAt;
    }

    public function getLastVisitAtOrThrow(): \DateTime
    {
        if ($this->lastVisitAt === null) {
            throw new \RuntimeException('failed to get lastVisitAt');
        }

        return $this->lastVisitAt;
    }

    public function advanceLastVisitAt(): \DateTime
    {
        $lastVisitAt = $this->getLastVisitAtOrThrow();

        $lastVisitAt = clone $lastVisitAt;

        $this->lastVisitAt = $lastVisitAt->add(new \DateInterval('PT' . $this->getCycleLength() . 'M'));

        return $this->lastVisitAt;
    }

    public function getReasonToCloseExploration(): ?string
    {
        $allNonLostExploratorsAreDead = $this->getNotLostActiveExplorators()->isEmpty();
        $allExplorationStepsDone = $this->getCycle() >= $this->getNumberOfSectionsToVisit();
        $allSectorsVisited = $this->getPlanet()->getUnvisitedSectors()->isEmpty();

        if ($allNonLostExploratorsAreDead) {
            return ExplorationEvent::ALL_EXPLORATORS_ARE_DEAD;
        }
        if ($allExplorationStepsDone || $allSectorsVisited) {
            return ExplorationEvent::ALL_SECTORS_VISITED;
        }

        return null;
    }

    public function getIgnoreNextSectorSelection(): bool
    {
        return $this->ignoreNextSectorSelection;
    }

    public function setIgnoreNextSectorSelection(bool $ignoreNextSectorSelection): static
    {
        $this->ignoreNextSectorSelection = $ignoreNextSectorSelection;

        return $this;
    }
}
