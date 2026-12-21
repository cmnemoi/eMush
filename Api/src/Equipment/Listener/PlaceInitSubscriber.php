<?php

declare(strict_types=1);

namespace Mush\Equipment\Listener;

use Mush\Daedalus\Service\GetHolidayForDaedalusService;
use Mush\Equipment\Entity\Config\SpaceShipConfig;
use Mush\Equipment\Entity\Door;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\EquipmentEventReason;
use Mush\Equipment\Enum\GameDrugEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Service\EquipmentServiceInterface;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Game\Enum\HolidayEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Place\Entity\Place;
use Mush\Place\Enum\RoomEnum;
use Mush\Place\Event\PlaceInitEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class PlaceInitSubscriber implements EventSubscriberInterface
{
    public const int STARTING_MEDICATION = 8;
    public const int EXTRA_MEDICATION = 4;
    public const int DISTILLER_MEDICATION = 3;

    private GameEquipmentServiceInterface $gameEquipmentService;
    private EquipmentServiceInterface $equipmentService;

    public function __construct(
        GameEquipmentServiceInterface $gameEquipmentService,
        EquipmentServiceInterface $equipmentService,
        private GetHolidayForDaedalusService $getHolidayForDaedalusService,
        private RandomServiceInterface $randomService,
    ) {
        $this->gameEquipmentService = $gameEquipmentService;
        $this->equipmentService = $equipmentService;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            PlaceInitEvent::NEW_PLACE => 'onNewPlace',
        ];
    }

    public function onNewPlace(PlaceInitEvent $event): void
    {
        $place = $event->getPlace();
        $placeConfig = $event->getPlaceConfig();
        $daedalus = $place->getDaedalus();
        $reasons = $event->getTags();
        $time = $event->getTime();

        foreach ($placeConfig->getItems() as $itemName) {
            $itemConfig = $this->equipmentService->findByNameAndDaedalus($itemName, $daedalus);
            $this->gameEquipmentService->createGameEquipment($itemConfig, $place, $reasons, $time);
        }

        $this->createMedication($event); // only if medlab
        $this->initializeDistiller($event); // only if distiller room

        $patrolShipNames = $placeConfig->getPatrolShipNames();
        foreach ($placeConfig->getEquipments() as $equipmentName) {
            $equipmentConfig = $this->equipmentService->findByNameAndDaedalus($equipmentName, $daedalus);

            if (
                $equipmentConfig instanceof SpaceShipConfig
                && $equipmentConfig->getEquipmentName() === EquipmentEnum::PATROL_SHIP
            ) {
                /** @var string $patrolShipName */
                $patrolShipName = array_shift($patrolShipNames);
            } else {
                $patrolShipName = null;
            }

            $this->gameEquipmentService->createGameEquipment(
                equipmentConfig: $equipmentConfig,
                holder: $place,
                reasons: $reasons,
                time: $time,
                patrolShipName: $patrolShipName
            );
        }

        // initialize doors
        $doorConfig = $this->equipmentService->findByNameAndDaedalus(EquipmentEnum::DOOR, $daedalus);
        // @FIXME how to simplify that?
        foreach ($placeConfig->getDoors() as $doorName) {
            if (
                $roomDoor = $daedalus->getRooms()->filter( // If door already exist
                    static function (Place $room) use ($doorName) {
                        return $room->getDoors()->exists(static function ($key, Door $door) use ($doorName) {
                            return $door->getName() === $doorName;
                        });
                    }
                )->first()
            ) {
                /** @var Door $door */
                $door = $roomDoor->getDoors()->filter(static function (Door $door) use ($doorName) {
                    return $door->getName() === $doorName;
                })->first();
            } else { // else create new door
                $door = new Door($place);
                $door
                    ->setName($doorName)
                    ->setEquipment($doorConfig);
            }

            $door->addRoom($place);
            $this->gameEquipmentService->persist($door);
        }

        if ($this->shouldCreateAprilFoolsPavlov($event)) {
            $this->createAprilFoolsPavlov($event);
        }
    }

    private function shouldCreateAprilFoolsPavlov(PlaceInitEvent $event): bool
    {
        $place = $event->getPlace();
        $daedalus = $place->getDaedalus();

        return $this->getHolidayForDaedalusService->execute($daedalus) === HolidayEnum::APRIL_FOOLS && $place->getName() === RoomEnum::LABORATORY;
    }

    private function createAprilFoolsPavlov(PlaceInitEvent $event): void
    {
        $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: ItemEnum::PAVLOV,
            equipmentHolder: $event->getPlace(),
            reasons: [EquipmentEventReason::AWAKEN_PAVLOV],
            time: $event->getTime(),
            visibility: VisibilityEnum::PUBLIC,
        );
    }

    /**
     * Choose 8 medications, create one of each + 4 extra that are randomly choosen.
     */
    private function createMedication(PlaceInitEvent $event): void
    {
        if ($event->getPlace()->getName() !== RoomEnum::MEDLAB) {
            return;
        }

        $startingMedications = $this->randomService->getRandomElements(GameDrugEnum::getAll(), self::STARTING_MEDICATION);

        foreach ($startingMedications as $itemName) {
            $this->gameEquipmentService->createGameEquipmentFromName(
                $itemName,
                $event->getPlace(),
                $event->getTags(),
                $event->getTime()
            );
        }

        for ($i = 0; $i < self::EXTRA_MEDICATION; ++$i) {
            $itemName = $this->randomService->getRandomElement($startingMedications);

            $this->gameEquipmentService->createGameEquipmentFromName(
                $itemName,
                $event->getPlace(),
                $event->getTags(),
                $event->getTime()
            );
        }
    }

    /**
     * Add 3 medications to the distiller room.
     */
    private function initializeDistiller(PlaceInitEvent $event): void
    {
        if ($event->getPlace()->getName() !== RoomEnum::DISTILLER_INSIDE) {
            return;
        }

        $distillerMedications = $this->randomService->getRandomElements(GameDrugEnum::getAll(), self::DISTILLER_MEDICATION);

        foreach ($distillerMedications as $itemName) {
            $this->gameEquipmentService->createGameEquipmentFromName(
                $itemName,
                $event->getPlace(),
                $event->getTags(),
                $event->getTime()
            );
        }
    }
}
