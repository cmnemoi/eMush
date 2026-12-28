<?php

declare(strict_types=1);

namespace Mush\Status\Listener;

use Mush\Action\Enum\ActionEnum;
use Mush\Equipment\Entity\EquipmentHolderInterface;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Entity\GameItem;
use Mush\Equipment\Enum\GearItemEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Event\EquipmentEvent;
use Mush\Equipment\Event\TransformEquipmentEvent;
use Mush\Equipment\Service\DamageEquipmentServiceInterface;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Place\Entity\Place;
use Mush\Player\Entity\Player;
use Mush\RoomLog\Enum\LogEnum;
use Mush\RoomLog\Enum\StatusEventLogEnum;
use Mush\RoomLog\Service\RoomLogServiceInterface;
use Mush\Status\Entity\Status;
use Mush\Status\Enum\DaedalusStatusEnum;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Status\Enum\PlaceStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Status\Enum\StatusEnum;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class EquipmentSubscriber implements EventSubscriberInterface
{
    public const int ROOM_TO_PUT_ON_FIRE = 3;
    private DamageEquipmentServiceInterface $damageEquipmentService;
    private StatusServiceInterface $statusService;

    public function __construct(
        DamageEquipmentServiceInterface $damageEquipmentService,
        StatusServiceInterface $statusService,
        private RoomLogServiceInterface $roomLogService,
        private RandomServiceInterface $randomService,
    ) {
        $this->damageEquipmentService = $damageEquipmentService;
        $this->statusService = $statusService;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            EquipmentEvent::EQUIPMENT_TRANSFORM => [
                ['onEquipmentTransform', 1000], // change the status before original equipment is destroyed
            ],
            EquipmentEvent::EQUIPMENT_DESTROYED => [
                ['onEquipmentDestroyed'],
                ['onEquipmentRemovedFromInventory', -10],
            ],
            EquipmentEvent::EQUIPMENT_CREATED => [
                ['onNewEquipmentInInventory', -2000], // after the overflowing part has been solved
                ['onEquipmentCreated', 20],
            ],
            EquipmentEvent::INVENTORY_OVERFLOW => [
                ['onEquipmentRemovedFromInventory'],
            ],
            EquipmentEvent::CHANGE_HOLDER => [
                ['onEquipmentRemovedFromInventory', 2000],
                ['onNewEquipmentInInventory', -2000],
            ],
        ];
    }

    public function onEquipmentTransform(TransformEquipmentEvent $event): void
    {
        $newEquipment = $event->getGameEquipment();
        $oldEquipment = $event->getEquipmentFrom();

        $statuses = $oldEquipment->getStatuses();
        if ($event->isFromCookAction() || ($event->isFromHyperfreezeAction() && $newEquipment->isAStandardRation())) {
            $statuses = $this->removeStatusIfExists($statuses, EquipmentStatusEnum::CONTAMINATED);
        }
        $statuses = $this->removeStatusIfExists($statuses, EquipmentStatusEnum::HIDDEN);

        /** @var Status $status */
        foreach ($statuses as $status) {
            $this->statusService->createStatusFromName(
                $status->getName(),
                $newEquipment,
                $event->getTags(),
                $event->getTime(),
            );
        }
    }

    public function onEquipmentDestroyed(EquipmentEvent $event): void
    {
        $equipment = $event->getGameEquipment();
        $holder = $equipment->getHolder();
        $daedalus = $event->getDaedalus();

        $this->makeLaidDownPlayerGetUp($equipment, $event->getTags(), $event->getTime());

        if ($this->shouldRemoveBurdenedStatus($equipment, $holder)) {
            $this->statusService->removeStatus(PlayerStatusEnum::BURDENED, $event->getPlayerHolderOrThrow(), $event->getTags(), $event->getTime());
        }

        $this->statusService->removeAllStatuses($equipment, $event->getTags(), $event->getTime());

        if ($event->hasAllTags([GearItemEnum::INVERTEBRATE_SHELL, EquipmentStatusEnum::SMOULDERING]) && $event->doesNotHaveTag('shell_explosion')) {
            $event->addTag('shell_explosion');
            $this->breakPlaceEquipment($event);
        } elseif ($event->hasAllTags([ItemEnum::FUEL_CAPSULE, EquipmentStatusEnum::SMOULDERING]) && $equipment->getPlace()->hasStatus(PlaceStatusEnum::FUEL_EXPLOSION_OCCURED->toString()) === false) {
            $this->propagateFires($event);
        }

        $this->removeProtectedByPetStatus($equipment, $event);
    }

    public function onNewEquipmentInInventory(EquipmentEvent $event): void
    {
        $equipment = $event->getGameEquipment();
        $reasons = $event->getTags();
        $time = $event->getTime();
        $holder = $equipment->getHolder();

        if ($holder instanceof Player) {
            if ($equipment->hasStatus(EquipmentStatusEnum::HIDDEN)) {
                $this->statusService->removeStatus(EquipmentStatusEnum::HIDDEN, $equipment, $reasons, $time);
            } elseif (
                $equipment->hasStatus(EquipmentStatusEnum::HEAVY)
                && !$holder->hasStatus(PlayerStatusEnum::BURDENED)
            ) {
                $statusConfig = $this->statusService->getStatusConfigByNameAndDaedalus(PlayerStatusEnum::BURDENED, $holder->getDaedalus());
                $this->statusService->createStatusFromConfig($statusConfig, $holder, $reasons, $time);
            }
        }
    }

    public function onEquipmentCreated(EquipmentEvent $event): void
    {
        if ($event->getGameEquipment()->getName() === ItemEnum::STARMAP_FRAGMENT) {
            $this->statusService->createStatusFromName(
                statusName: DaedalusStatusEnum::FIRST_STARMAP_FRAGMENT,
                holder: $event->getDaedalus(),
                tags: $event->getTags(),
                time: $event->getTime(),
            );
        }
    }

    public function onEquipmentRemovedFromInventory(EquipmentEvent $event): void
    {
        $equipment = $event->getGameEquipment();
        $reasons = $event->getTags();
        $time = $event->getTime();

        $holder = $equipment->getHolder();
        if ($this->shouldRemoveBurdenedStatus($equipment, $holder)) {
            $this->statusService->removeStatus(PlayerStatusEnum::BURDENED, $event->getPlayerHolderOrThrow(), $reasons, $time);
        }
    }

    private function breakPlaceEquipment(EquipmentEvent $event): void
    {
        $place = $event->getGameEquipment()->getPlace();

        $breakablePlaceEquipment = $place->getEquipments()->filter(static function (GameEquipment $equipment) use ($event) {
            return $equipment->getEquipment()->canBeDamaged() && $event->getGameEquipment() !== $equipment;
        });

        $this->roomLogService->createLog(
            LogEnum::INVERTEBRATE_SHELL_EXPLOSION,
            $place,
            VisibilityEnum::PUBLIC,
            'event_log',
            dateTime: $event->getTime()
        );

        /** @var GameEquipment $equipment */
        foreach ($breakablePlaceEquipment as $equipment) {
            $this->damageEquipmentService->execute(
                gameEquipment: $equipment,
                tags: $event->getTags(),
                time: $event->getTime(),
                visibility: VisibilityEnum::PUBLIC,
            );
        }
    }

    private function propagateFires(EquipmentEvent $event): void
    {
        $place = $event->getGameEquipment()->getPlace();

        // get up to 3 adjacent rooms
        /** @var Place[] $placesToPutOnFire */
        $placesToPutOnFire = $this->randomService->getRandomElements(
            $place->getAdjacentRoomsAsPlaceCollection()
                ->getAllInsideDaedalus()
                ->getAllWithoutStatus(StatusEnum::FIRE)
                ->toArray(),
            self::ROOM_TO_PUT_ON_FIRE
        );

        // add the original room if not on fire already
        if ($place->hasStatus(StatusEnum::FIRE) === false) {
            $placesToPutOnFire[] = $place;
        }

        // make the log
        $this->roomLogService->createLog(
            LogEnum::FUEL_EXPLOSION,
            $place,
            VisibilityEnum::PUBLIC,
            'event_log',
            dateTime: $event->getTime()
        );

        // everything is on fire now
        foreach ($placesToPutOnFire as $targetPlace) {
            $this->statusService->createStatusFromName(
                StatusEnum::FIRE,
                $targetPlace,
                $event->getTags(),
                $event->getTime()
            );
        }

        // mark the room to prevent another explosion
        $this->statusService->createStatusFromName(
            PlaceStatusEnum::FUEL_EXPLOSION_OCCURED->toString(),
            $place,
            $event->getTags(),
            $event->getTime()
        );
    }

    private function makeLaidDownPlayerGetUp(
        GameEquipment $equipment,
        array $tags,
        \DateTime $time
    ): void {
        if (!$equipment->getEquipment()->hasAction(ActionEnum::LIE_DOWN)) {
            return;
        }

        $tags[] = StatusEventLogEnum::GET_UP_BED_BROKEN;

        $status = $equipment->getTargetingStatusByName(PlayerStatusEnum::LYING_DOWN);

        if ($status !== null) {
            $player = $status->getPlayerOwnerOrThrow();
            $this->statusService->removeStatus(
                PlayerStatusEnum::LYING_DOWN,
                $player,
                $tags,
                $time,
                VisibilityEnum::PUBLIC,
            );
        }
    }

    private function removeStatusIfExists(object $statuses, string $statusToRemove): object
    {
        return $statuses->filter(static fn (Status $status) => $status->getName() !== $statusToRemove);
    }

    private function shouldRemoveBurdenedStatus(GameEquipment $equipment, EquipmentHolderInterface $holder): bool
    {
        if (!$holder instanceof Player) {
            return false;
        }

        return $holder->hasStatus(PlayerStatusEnum::BURDENED)
            && $equipment->hasStatus(EquipmentStatusEnum::HEAVY)
            && $holder->getItems()->filter(static fn (GameItem $item) => $item->hasStatus(EquipmentStatusEnum::HEAVY))->count() <= 1;
    }

    private function removeProtectedByPetStatus(GameEquipment $equipment, EquipmentEvent $event): void
    {
        // protection in case the equipment is already destroyed
        if ($equipment->isNull()) {
            return;
        }
        $status = $this->statusService->getByTargetAndName($equipment, PlayerStatusEnum::PROTECTED_BY_PET);
        if (!$status) {
            return;
        }

        $this->statusService->removeStatus(
            PlayerStatusEnum::PROTECTED_BY_PET,
            $status->getOwner(),
            $event->getTags(),
            $event->getTime()
        );
    }
}
