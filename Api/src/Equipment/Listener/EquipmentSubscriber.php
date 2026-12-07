<?php

declare(strict_types=1);

namespace Mush\Equipment\Listener;

use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\GameRationEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Event\EquipmentEvent;
use Mush\Equipment\Event\EquipmentInitEvent;
use Mush\Equipment\Event\InteractWithEquipmentEvent;
use Mush\Equipment\Event\MoveEquipmentEvent;
use Mush\Equipment\Event\TransformEquipmentEvent;
use Mush\Equipment\Service\DeleteEquipmentServiceInterface;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Player\Entity\Player;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Status\Enum\StatusEnum;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class EquipmentSubscriber implements EventSubscriberInterface
{
    private GameEquipmentServiceInterface $gameEquipmentService;
    private EventServiceInterface $eventService;
    private DeleteEquipmentServiceInterface $deleteEquipmentService;
    private StatusServiceInterface $statusService;

    public function __construct(
        GameEquipmentServiceInterface $gameEquipmentService,
        EventServiceInterface $eventService,
        DeleteEquipmentServiceInterface $deleteEquipmentService,
        StatusServiceInterface $statusService
    ) {
        $this->gameEquipmentService = $gameEquipmentService;
        $this->eventService = $eventService;
        $this->deleteEquipmentService = $deleteEquipmentService;
        $this->statusService = $statusService;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            EquipmentEvent::EQUIPMENT_CREATED => [
                ['initModifier', 1000],
                ['checkInventoryOverflow'],
            ],
            EquipmentEvent::INVENTORY_OVERFLOW => [
                ['onInventoryOverflow', -1000],
            ],
            EquipmentEvent::EQUIPMENT_DESTROYED => [
                ['onEquipmentDestroyed', -1000], // the equipment is deleted after every other effect has been applied
                ['beforeEquipmentDestroyed', 10],
            ],
            EquipmentEvent::EQUIPMENT_DELETE => [
                ['onEquipmentDelete'],
            ],
            EquipmentEvent::EQUIPMENT_TRANSFORM => [
                ['initModifier', 1000],
                ['checkInventoryOverflow', -1001],
                ['onEquipmentDestroyed', -1000], // the equipment is deleted after every other effect has been applied
            ],
            EquipmentEvent::CHANGE_HOLDER => [
                ['onChangeHolder', -100], // the equipment is deleted after every other effect has been applied
            ],
        ];
    }

    public function initModifier(EquipmentEvent $event): void
    {
        $equipment = $event->getGameEquipment();
        $config = $equipment->getEquipment();
        $reasons = $event->getTags();
        $time = $event->getTime();

        $equipmentEvent = new EquipmentInitEvent(
            $equipment,
            $config,
            $reasons,
            $time
        );

        $this->eventService->callEvent($equipmentEvent, EquipmentInitEvent::NEW_EQUIPMENT);
    }

    public function onEquipmentDestroyed(EquipmentEvent $event): void
    {
        $this->createHydropotIfPlantIsDestroyedByFire($event);

        $this->eventService->callEvent($event, EquipmentEvent::EQUIPMENT_DELETE);
    }

    public function beforeEquipmentDestroyed(EquipmentEvent $event): void
    {
        $this->removeQueuedItemsIfTabulatrixDestroyed($event);
        $this->createAlienSteakIfChickenIsKilled($event);
    }

    public function onEquipmentDelete(EquipmentEvent $event): void
    {
        if ($event instanceof TransformEquipmentEvent) {
            $equipment = $event->getEquipmentFrom();
        } else {
            $equipment = $event->getGameEquipment();
        }

        $this->gameEquipmentService->delete($equipment);
    }

    public function onInventoryOverflow(EquipmentEvent $event): void
    {
        $equipment = $event->getGameEquipment();
        $equipment->setHolder($equipment->getPlace());
        $this->gameEquipmentService->persist($equipment);
    }

    public function checkInventoryOverflow(EquipmentEvent $event): void
    {
        $equipment = $event->getGameEquipment();
        $holder = $equipment->getHolder();

        if ($holder instanceof Player
            && $holder->getEquipments()->count() > $holder->getPlayerInfo()->getCharacterConfig()->getMaxItemInInventory()
        ) {
            $equipmentEvent = new InteractWithEquipmentEvent(
                $equipment,
                $holder,
                VisibilityEnum::HIDDEN,
                $event->getTags(),
                new \DateTime()
            );

            $this->eventService->callEvent($equipmentEvent, EquipmentEvent::INVENTORY_OVERFLOW);
        }
    }

    public function onChangeHolder(MoveEquipmentEvent $event): void
    {
        $equipment = $event->getGameEquipment();
        $newHolder = $event->getNewHolder();

        $equipment->setHolder($newHolder);

        $this->gameEquipmentService->persist($equipment);
    }

    private function removeQueuedItemsIfTabulatrixDestroyed(EquipmentEvent $event): void
    {
        if ($event->getGameEquipment()->getName() !== EquipmentEnum::TABULATRIX) {
            return;
        }

        $itemsToDestroy = $event->getDaedalus()->getTabulatrixQueue()->getEquipments();

        foreach ($itemsToDestroy as $item) {
            $this->deleteEquipmentService->execute($item);
        }
    }

    private function createHydropotIfPlantIsDestroyedByFire(EquipmentEvent $event): void
    {
        $gameEquipment = $event->getGameEquipment();
        if (!$gameEquipment->isAPlant() || !$event->hasAnyTag([StatusEnum::FIRE, EquipmentStatusEnum::PLANT_DISEASED])) {
            return;
        }

        $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: ItemEnum::HYDROPOT,
            equipmentHolder: $gameEquipment->getPlace(),
            reasons: [],
            time: new \DateTime(),
        );
    }

    private function createAlienSteakIfChickenIsKilled(EquipmentEvent $event): void
    {
        $gameEquipment = $event->getGameEquipment();
        if (!$gameEquipment->isSpaceChicken()) {
            return;
        }

        $steak = $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: GameRationEnum::ALIEN_STEAK,
            equipmentHolder: $gameEquipment->getPlace(),
            reasons: $event->getTags(),
            time: $event->getTime(),
        );

        $infectedStatus = $gameEquipment->getStatusByName(EquipmentStatusEnum::CHICKEN_INFECTED);
        if ($infectedStatus) {
            $mush = $infectedStatus->getPlayerTargetOrThrow();
            $this->statusService->createOrIncrementChargeStatus(
                name: EquipmentStatusEnum::CONTAMINATED,
                holder: $steak,
                tags: $event->getTags(),
                time: $event->getTime(),
                target: $mush
            );
        }
    }
}
