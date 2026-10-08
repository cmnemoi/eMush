<?php

declare(strict_types=1);

namespace Mush\Status\Listener;

use Mush\Hunter\Event\HunterCycleEvent;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class HunterCycleSubscriber implements EventSubscriberInterface
{
    public function __construct(private StatusServiceInterface $statusService) {}

    public static function getSubscribedEvents(): array
    {
        return [
            HunterCycleEvent::HUNTER_NEW_CYCLE => 'onNewCycle',
        ];
    }

    public function onNewCycle(HunterCycleEvent $event): void
    {
        $attackingHunters = $event->getDaedalus()->getHuntersAroundDaedalus();

        foreach ($attackingHunters as $hunter) {
            $this->statusService->handleStatusCycle($hunter, $event->getTags(), $event->getTime());
        }
    }
}
