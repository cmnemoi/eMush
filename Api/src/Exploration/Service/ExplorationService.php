<?php

declare(strict_types=1);

namespace Mush\Exploration\Service;

use Doctrine\ORM\EntityManagerInterface;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Exploration\Entity\ClosedExploration;
use Mush\Exploration\Entity\Exploration;
use Mush\Exploration\Entity\Planet;
use Mush\Exploration\Entity\PlanetSector;
use Mush\Exploration\Entity\PlanetSectorConfig;
use Mush\Exploration\Entity\PlanetSectorEventConfig;
use Mush\Exploration\Enum\PlanetSectorEnum;
use Mush\Exploration\Event\ExplorationEvent;
use Mush\Exploration\Event\ExplorationSelectionEvent;
use Mush\Exploration\Event\PlanetSectorEvent;
use Mush\Exploration\Repository\ClosedExplorationRepository;
use Mush\Game\Entity\Collection\ProbaCollection;
use Mush\Game\Service\EventServiceInterface;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Player\Entity\ClosedPlayer;
use Mush\Player\Entity\Collection\PlayerCollection;
use Mush\Player\Entity\Player;
use Mush\Project\Enum\ProjectName;

final class ExplorationService implements ExplorationServiceInterface
{
    private EntityManagerInterface $entityManager;
    private EventServiceInterface $eventService;
    private PlanetServiceInterface $planetService;
    private RandomServiceInterface $randomService;
    private ClosedExplorationRepository $closedExplorationRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        EventServiceInterface $eventService,
        PlanetServiceInterface $planetService,
        RandomServiceInterface $randomService,
        ClosedExplorationRepository $closedExplorationRepository
    ) {
        $this->entityManager = $entityManager;
        $this->eventService = $eventService;
        $this->planetService = $planetService;
        $this->randomService = $randomService;
        $this->closedExplorationRepository = $closedExplorationRepository;
    }

    public function createExploration(PlayerCollection $players, GameEquipment $explorationShip, int $numberOfSectorsToVisit, array $reasons): Exploration
    {
        $explorator = $players->first();
        if (!$explorator) {
            throw new \RuntimeException('You need a non-empty explorator collection to create an exploration');
        }
        $daedalus = $explorator->getDaedalus();

        $planet = $this->planetService->findPlanetInDaedalusOrbit($daedalus);
        if ($planet === null) {
            throw new \RuntimeException('There should be one planet in daedalus orbit');
        }

        $exploration = new Exploration($planet);
        $exploration->setExplorators($players);
        $exploration->getClosedExploration()->setUuid($this->closedExplorationRepository->generateUniqueUuid());
        $exploration->getClosedExploration()->setClosedExplorators($players->map(static fn (Player $player) => $player->getPlayerInfo()->getClosedPlayer())->toArray());
        $exploration->setNumberOfSectionsToVisit($numberOfSectorsToVisit + $exploration->countSkillExtendingExploration());

        if ($exploration->getNumberOfSectionsToVisit() < 1) {
            throw new \RuntimeException('You cannot visit less than 1 sector');
        }
        $exploration->setShipUsedName($explorationShip->getName());
        $exploration->setStartPlaceName($explorationShip->getPlace()->getName());

        $this->persist([$exploration]);

        $createdAt = $exploration->instantiateLastVisitAt();

        $explorationEvent = new ExplorationEvent(
            exploration: $exploration,
            tags: $reasons,
            time: $createdAt,
        );
        $this->eventService->callEvent($explorationEvent, ExplorationEvent::EXPLORATION_STARTED);

        return $exploration;
    }

    public function closeExploration(Exploration $exploration, array $reasons, ?Player $author = null): void
    {
        $exploration->setNextSector(null);

        $closedExploration = $exploration->getClosedExploration();

        $explorationEvent = new ExplorationEvent(
            exploration: $exploration,
            tags: $reasons,
            time: new \DateTime(),
            author: $author
        );
        $explorationEvent->addTag(ExplorationEvent::EXPLORATION_FINISHED);

        $this->eventService->callEvent($explorationEvent, ExplorationEvent::EXPLORATION_FINISHED);

        $closedExploration->finishExploration();

        $this->delete([$exploration]);
        if (\in_array(ExplorationEvent::ALL_EXPLORATORS_STUCKED, $reasons, true)) {
            $this->delete([$closedExploration]);
        }
    }

    public function dispatchLandingEvent(Exploration $exploration, \DateTime $time = new \DateTime()): Exploration
    {
        $planet = $exploration->getPlanet();

        $landingSectorConfig = $this->findPlanetSectorConfigBySectorName(PlanetSectorEnum::LANDING);
        $landingSector = new PlanetSector($landingSectorConfig, $planet);

        if ($exploration->hasAPilotAlive() || $exploration->getDaedalus()->hasFinishedProject(ProjectName::ICARUS_ANTIGRAV_PROPELLER)) {
            $eventConfig = $this->findPlanetSectorEventConfigByName(PlanetSectorEvent::NOTHING_TO_REPORT);

            $planetSectorEvent = new PlanetSectorEvent(
                planetSector: $landingSector,
                config: $eventConfig,
            );

            if ($exploration->getDaedalus()->hasFinishedProject(ProjectName::ICARUS_ANTIGRAV_PROPELLER)) {
                $planetSectorEvent->addTag('always_successful_thanks_to_project');
            } else {
                $planetSectorEvent->addTag('always_successful_thanks_to_pilot');
            }
        } else {
            $eventKey = $this->drawPlanetSectorEvent($landingSector, $exploration);
            $eventConfig = $this->findPlanetSectorEventConfigByName($eventKey);

            $planetSectorEvent = new PlanetSectorEvent(
                planetSector: $landingSector,
                config: $eventConfig,
                time: $time,
            );
        }
        $this->eventService->callEvent($planetSectorEvent, PlanetSectorEvent::PLANET_SECTOR_EVENT);

        $reason = $exploration->getReasonToCloseExploration();
        if ($reason !== null) {
            $this->closeExploration($exploration, [$reason]);
        }

        return $exploration;
    }

    public function dispatchExplorationEvent(Exploration $exploration, \DateTime $time = new \DateTime()): Exploration
    {
        $reason = $exploration->getReasonToCloseExploration();
        if ($reason !== null) {
            $this->closeExploration($exploration, [$reason]);

            return $exploration;
        }

        $closedExploration = $exploration->getClosedExploration();
        $sector = $exploration->getNextSectorOrThrow();

        $sector->visit();
        $closedExploration->addExploredSectorKey($sector->getName());

        $eventKey = $this->drawPlanetSectorEvent($sector, $exploration);
        $eventConfig = $this->findPlanetSectorEventConfigByName($eventKey);

        $event = new PlanetSectorEvent(
            planetSector: $sector,
            config: $eventConfig,
            time: $time,
        );
        $this->eventService->callEvent($event, PlanetSectorEvent::PLANET_SECTOR_EVENT);

        $exploration->incrementCycle();

        $reason = $exploration->getReasonToCloseExploration();
        if (!$exploration->isFinished() && $reason !== null) {
            $this->closeExploration($exploration, [$reason]);
        }

        return $exploration;
    }

    /**
     * @psalm-suppress PossiblyNullArgument
     */
    public function getDummyExplorationForLostPlayer(ClosedExploration $closedExploration): Exploration
    {
        /** @var Daedalus $daedalus */
        $daedalus = $closedExploration->getDaedalusInfo()->getDaedalus();

        /** @var Planet $planet */
        $planet = $this->planetService->findPlanetInDaedalusOrbit($daedalus);

        $dummyExploration = new Exploration($planet);
        $dummyExploration->setCreatedAt($closedExploration->getCreatedAt());
        $dummyExploration->setUpdatedAt($closedExploration->getUpdatedAt());
        $dummyExploration->setStartDay($closedExploration->getStartDay());
        $dummyExploration->setStartCycle($closedExploration->getStartCycle());
        $dummyExploration->instantiateLastVisitAt();

        /** @var array<int, Player> $explorators */
        $explorators = $closedExploration
            ->getClosedExplorators()
            ->map(static fn (ClosedPlayer $player) => $player->getPlayerInfo()->getPlayer())
            ->filter(static fn (?Player $player) => $player instanceof Player)
            ->toArray();

        $dummyExploration->setExplorators(new PlayerCollection($explorators));
        foreach ($closedExploration->getLogs() as $log) {
            $dummyExploration->getClosedExploration()->addLog($log);
        }

        $dummyExploration->getClosedExploration()->finishExploration();

        return $dummyExploration;
    }

    public function persist(array $entities): void
    {
        foreach ($entities as $entity) {
            $this->entityManager->persist($entity);
        }

        $this->entityManager->flush();
    }

    public function selectNextSectorIfAble(Exploration $exploration): Exploration
    {
        $planet = $exploration->getPlanet();
        // do not roll a next sector if the planet is fully explored or the exploration is about to close
        if ($exploration->getPlanet()->getUnvisitedSectors()->isEmpty() || $exploration->getCycle() >= $exploration->getNumberOfSectionsToVisit()) {
            $exploration->setNextSector(null);
        } // if a sector has already been selected through other means, don't select another one
        elseif ($exploration->getIgnoreNextSectorSelection()) {
            $exploration->setIgnoreNextSectorSelection(false);
        } else {
            /** @var PlanetSector $sector */
            $sector = $this->randomService->getRandomPlanetSectorsToVisit($planet, 1)->first();

            $exploration->setNextSector($sector);
        }

        return $exploration;
    }

    public function getPlanetSectorEventProbaCollection(PlanetSector $sector, Exploration $exploration): ProbaCollection
    {
        $sectorEvents = clone $sector->getExplorationEvents();

        $event = new ExplorationSelectionEvent(
            $exploration,
            $sectorEvents,
            [$sector->getName()],
            new \DateTime(),
            $exploration->getOneActiveNotLostExplorator()
        );

        $event = $this->eventService->computeExplorationEventModifications($event, ExplorationSelectionEvent::SECTOR_SELECTION);

        if ($event instanceof ExplorationSelectionEvent) {
            $sectorEvents = $event->getPlanetSectorEvents();

            if ($exploration->isSabotaged()) {
                if ($sector->getName() !== PlanetSectorEnum::CRISTAL_FIELD) {
                    /** @var string $eventKey */
                    foreach ($sectorEvents->getKeys() as $eventKey) {
                        if (!$this->findPlanetSectorEventConfigByName($eventKey)->isNegative()) {
                            $sectorEvents->remove($eventKey);
                        }
                    }
                } else {
                    $sectorEvents = new ProbaCollection([PlanetSectorEvent::MUSH_TRAP => 1]);
                }
            }

            // if after removing all negative event we don't have any, add a nothing to report.
            if ($sectorEvents->isEmpty()) {
                $sectorEvents->setElementProbability(PlanetSectorEvent::NOTHING_TO_REPORT, 1);
            }

            return $sectorEvents;
        }

        throw new \Exception('Exploration selection event was prevented');
    }

    public function selectNextSectorFromAlreadyVisitedSectors(Exploration $exploration): Exploration
    {
        $planet = $exploration->getPlanet();

        // do not roll a next sector if the exploration is about to close
        if ($exploration->getPlanet()->getVisitedSectors()->isEmpty() || $exploration->getCycle() >= $exploration->getNumberOfSectionsToVisit() + 1) {
            return $exploration;
        }

        /** @var PlanetSector $sector */
        $sector = $this->randomService->getRandomPlanetSectorsToRevisit($planet, 1)->first();

        if ($sector) {
            $exploration->setNextSector($sector);
        }

        return $exploration;
    }

    private function drawPlanetSectorEvent(PlanetSector $sector, Exploration $exploration): string
    {
        $sectorEvents = $this->getPlanetSectorEventProbaCollection($sector, $exploration);

        return (string) $this->randomService->getSingleRandomElementFromProbaCollection($sectorEvents);
    }

    private function findPlanetSectorConfigBySectorName(string $sectorName): PlanetSectorConfig
    {
        $planetSector = $this->entityManager->getRepository(PlanetSectorConfig::class)->findOneBySectorName($sectorName);
        if ($planetSector === null) {
            throw new \RuntimeException('PlanetSectorConfig not found for sector ' . $sectorName);
        }

        return $planetSector;
    }

    private function findPlanetSectorEventConfigByName(string $eventKey): PlanetSectorEventConfig
    {
        $eventConfig = $this->entityManager->getRepository(PlanetSectorEventConfig::class)->findOneByName($eventKey);
        if (!$eventConfig) {
            throw new \RuntimeException('PlanetSectorEventConfig not found for event ' . $eventKey);
        }

        return $eventConfig;
    }

    private function delete(array $entities): void
    {
        foreach ($entities as $entity) {
            $this->entityManager->remove($entity);
        }

        $this->entityManager->flush();
    }
}
