<?php

declare(strict_types=1);

namespace Mush\Disease\Listener;

use Mush\Disease\Service\PlayerDiseaseServiceInterface;
use Mush\Game\Enum\EventPriorityEnum;
use Mush\Player\Event\PlayerCycleEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class PlayerCycleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private PlayerDiseaseServiceInterface $playerDiseaseService,
    ) {}

    public static function getSubscribedEvents()
    {
        return [
            PlayerCycleEvent::PLAYER_NEW_CYCLE => ['onPlayerNewCycle', EventPriorityEnum::BEFORE_HIGH],
        ];
    }

    public function onPlayerNewCycle(PlayerCycleEvent $event): void
    {
        $this->playerDiseaseService->handleNewCycleForPlayer($event->getPlayer(), $event->getTime());
    }
}
