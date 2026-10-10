<?php

declare(strict_types=1);

namespace Mush\Daedalus\Listener;

use Mush\Daedalus\Repository\DaedalusRepositoryInterface;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Event\EquipmentEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final readonly class EquipmentCreatedSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private DaedalusRepositoryInterface $daedalusRepository,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            EquipmentEvent::EQUIPMENT_CREATED => 'onEquipmentCreated',
        ];
    }

    public function onEquipmentCreated(EquipmentEvent $event): void
    {
        if ($event->getGameEquipment()->getName() !== ItemEnum::STARMAP_FRAGMENT) {
            return;
        }

        $event->getDaedalusStatistics()->incrementStarmapFragmentsFound();

        $this->daedalusRepository->save($event->getDaedalus());
    }
}
