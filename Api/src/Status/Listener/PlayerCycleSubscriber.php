<?php

declare(strict_types=1);

namespace Mush\Status\Listener;

use Mush\Player\Event\PlayerCycleEvent;
use Mush\Status\Entity\ChargeStatus;
use Mush\Status\Enum\PlayerStatusEnum;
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

        $this->tryToResetAttemptDetachedStatus($event);
    }

    private function tryToResetAttemptDetachedStatus(PlayerCycleEvent $event): void
    {
        $player = $event->getPlayer();

        /** @var ?ChargeStatus $attemptDetached */
        $attemptDetached = $player->getStatusByName(PlayerStatusEnum::ATTEMPT_DETACHED);

        if ($attemptDetached === null) {
            return;
        }

        // If the player is alone in the room, do nothing
        if ($player->getPlace()->getAlivePlayers()->count() < 2) {
            return;
        }

        $attemptDetached->setCharge(0);
    }
}
