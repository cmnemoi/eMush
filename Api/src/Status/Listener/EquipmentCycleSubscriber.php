<?php

declare(strict_types=1);

namespace Mush\Status\Listener;

use Mush\Equipment\Event\EquipmentCycleEvent;
use Mush\Game\Enum\EventPriorityEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class EquipmentCycleSubscriber implements EventSubscriberInterface
{
    private EventServiceInterface $eventService;

    public function __construct(
        private StatusServiceInterface $statusService,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            EquipmentCycleEvent::EQUIPMENT_NEW_CYCLE => ['onNewCycle', EventPriorityEnum::NORMAL],
        ];
    }

    public function onNewCycle(EquipmentCycleEvent $event): void
    {
        $this->statusService->handleStatusCycle($event->getGameEquipment(), $event->getTags(), $event->getTime());
    }
}
