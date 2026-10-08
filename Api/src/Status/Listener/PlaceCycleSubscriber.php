<?php

declare(strict_types=1);

namespace Mush\Status\Listener;

use Mush\Place\Event\PlaceCycleEvent;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class PlaceCycleSubscriber implements EventSubscriberInterface
{
    public function __construct(private StatusServiceInterface $statusService) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PlaceCycleEvent::PLACE_NEW_CYCLE => 'onNewCycle',
        ];
    }

    public function onNewCycle(PlaceCycleEvent $event): void
    {
        $this->statusService->handleStatusCycle($event->getPlace(), $event->getTags(), $event->getTime());
    }
}
