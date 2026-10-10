<?php

declare(strict_types=1);

namespace Mush\Daedalus\Listener;

use Mush\Daedalus\Repository\DaedalusRepositoryInterface;
use Mush\Exploration\Event\PlanetSectorEvent;
use Mush\Game\Enum\EventPriorityEnum;
use Mush\Player\Enum\EndCauseEnum;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final readonly class MankarogKilledSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private DaedalusRepositoryInterface $daedalusRepository,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            // Fight outcome tags are added while the event is handled, so we
            // must run after the handler, thus the VERY_LOW priority.
            PlanetSectorEvent::PLANET_SECTOR_EVENT => ['onPlanetSectorEvent', EventPriorityEnum::VERY_LOW],
        ];
    }

    public function onPlanetSectorEvent(PlanetSectorEvent $event): void
    {
        if (!$event->hasAllTags([PlanetSectorEvent::FIGHT_WON, EndCauseEnum::MANKAROG])) {
            return;
        }

        $event->getDaedalusStatistics()->incrementMankarogKillCount();

        $this->daedalusRepository->save($event->getDaedalus());
    }
}
