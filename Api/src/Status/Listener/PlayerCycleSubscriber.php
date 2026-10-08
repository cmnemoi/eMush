<?php

declare(strict_types=1);

namespace Mush\Status\Listener;

use Mush\Player\Event\PlayerCycleEvent;
use Mush\Status\Service\MakePlayerInactiveService;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class PlayerCycleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private MakePlayerInactiveService $makePlayerInactiveService,
        private StatusServiceInterface $statusService,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PlayerCycleEvent::PLAYER_NEW_CYCLE => 'onNewCycle',
        ];
    }

    public function onNewCycle(PlayerCycleEvent $event): void
    {
        $this->statusService->handleStatusCycle($event->getPlayer(), $event->getTags(), $event->getTime());

        $this->makePlayerInactiveService->execute($event->getPlayer());
    }
}
