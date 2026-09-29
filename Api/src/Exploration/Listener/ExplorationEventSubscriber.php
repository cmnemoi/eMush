<?php

declare(strict_types=1);

namespace Mush\Exploration\Listener;

use Mush\Exploration\Entity\Exploration;
use Mush\Exploration\Event\ExplorationEvent;
use Mush\Exploration\Service\ExplorationServiceInterface;
use Mush\Game\Enum\EventPriorityEnum;
use Mush\Player\Entity\Player;
use Mush\Player\Enum\EndCauseEnum;
use Mush\Player\Service\PlayerServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class ExplorationEventSubscriber implements EventSubscriberInterface
{
    private ExplorationServiceInterface $explorationService;
    private PlayerServiceInterface $playerService;

    public function __construct(ExplorationServiceInterface $explorationService, PlayerServiceInterface $playerService)
    {
        $this->explorationService = $explorationService;
        $this->playerService = $playerService;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ExplorationEvent::ALL_EXPLORATORS_STUCKED => 'onAllExploratorsStucked',
            ExplorationEvent::EXPLORATION_STARTED => ['onExplorationStarted', EventPriorityEnum::LOW],
            ExplorationEvent::EXPLORATION_NEW_CYCLE => ['onExplorationNewCycle', EventPriorityEnum::LOW],
        ];
    }

    public function onAllExploratorsStucked(ExplorationEvent $event): void
    {
        $this->explorationService->closeExploration($event->getExploration(), $event->getTags());
    }

    public function onExplorationStarted(ExplorationEvent $event): void
    {
        $exploration = $this->explorationService->dispatchLandingEvent($event->getExploration(), $event->getTime());

        $this->explorationService->selectNextSectorIfAble($exploration);
        $this->explorationService->persist([$exploration]);
    }

    public function onExplorationNewCycle(ExplorationEvent $event): void
    {
        $closedExploration = $event->getExploration()->getClosedExploration();
        $exploration = $this->explorationService->dispatchExplorationEvent($event->getExploration(), $event->getTime());

        $this->killLostPlayersIfNeeded($event);

        // Exploration might have been closed early, if the "Back to Daedalus" event is triggered !
        if ($closedExploration->isExplorationFinished()) {
            return;
        }

        $this->explorationService->selectNextSectorIfAble($exploration);
        $this->explorationService->persist([$exploration]);
    }

    /**
     * Kill all lost players if there is any and the planet no longer has any lost sector on it.
     */
    private function killLostPlayersIfNeeded(ExplorationEvent $event): void
    {
        $exploration = $event->getExploration();
        $lostPlayers = $exploration->getDaedalus()->getLostPlayers();
        $lostSectors = $exploration->getPlanet()->getUnvisitedLostSectors();
        if (!$lostPlayers->isEmpty() && $lostSectors->isEmpty()) {
            /** @var Player $player */
            foreach ($lostPlayers as $player) {
                $this->playerService->killPlayer(
                    player: $player,
                    endReason: EndCauseEnum::EXPLORATION_LOST,
                    time: $event->getTime()
                );
            }
        }
    }
}
