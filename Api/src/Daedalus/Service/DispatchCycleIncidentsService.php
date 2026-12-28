<?php

declare(strict_types=1);

namespace Mush\Daedalus\Service;

use Mush\Daedalus\Entity\Collection\CycleIncidentCollection;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Enum\CycleIncidentEnum;
use Mush\Daedalus\ValueObject\CycleIncident;
use Mush\Equipment\Criteria\GameEquipmentCriteria;
use Mush\Equipment\Entity\Door;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\GamePlantEnum;
use Mush\Equipment\Repository\GameEquipmentRepositoryInterface;
use Mush\Game\Entity\Collection\ProbaCollection;
use Mush\Game\Service\Random\ProbaCollectionRandomElementServiceInterface;
use Mush\Game\Service\Random\RandomFloatServiceInterface;
use Mush\Place\Entity\Place;
use Mush\Player\Entity\Player;
use Mush\Status\Enum\DaedalusStatusEnum;
use Mush\Status\Enum\PlaceStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Status\Enum\StatusEnum;

final class DispatchCycleIncidentsService
{
    private const FIRE_ORIGIN_PARENT_CHARGE = 1; // a fire origin has no parent: we act as if its parent charge was 1
    private const INCIDENT_POINTS_THRESHOLD = 18;
    private const STARTING_FIRE_EXTRA = 2; // 1 starting fire + X extra around it

    public function __construct(
        private DaedalusIncidentServiceInterface $daedalusIncidentService,
        private GameEquipmentRepositoryInterface $gameEquipmentRepository,
        private ProbaCollectionRandomElementServiceInterface $probaCollectionRandomElement,
        private RandomFloatServiceInterface $randomFloat,
    ) {}

    public function execute(Daedalus $daedalus, \DateTime $time): bool
    {
        if ($this->isPrevented($daedalus, $time)) {
            return false;
        }

        $this->dispatchIncidents($daedalus, $time);

        return true;
    }

    private function triggerIncidentForDaedalus(CycleIncident $incident, Daedalus $daedalus, \DateTime $time): void
    {
        $targets = $incident->targets;

        match ($incident->name) {
            CycleIncidentEnum::FIRE_START => $this->handleStartingFire(
                incident: $incident,
                daedalus: $daedalus,
                time: $time,
            ),
            CycleIncidentEnum::FIRE_EXTRA => $this->daedalusIncidentService->handleFireEvents(
                parentChargeByRoomName: $targets,
                daedalus: $daedalus,
                date: $time,
            ),
            CycleIncidentEnum::OXYGEN_LEAK => $this->daedalusIncidentService->handleOxygenTankBreak(
                tanks: $targets,
                date: $time,
            ),
            CycleIncidentEnum::FUEL_LEAK => $this->daedalusIncidentService->handleFuelTankBreak(
                tanks: $targets,
                date: $time,
            ),
            CycleIncidentEnum::JOLT => $this->daedalusIncidentService->handleTremorEvents(
                rooms: $targets,
                date: $time,
            ),
            CycleIncidentEnum::EQUIPMENT_FAILURE => $this->daedalusIncidentService->handleEquipmentBreak(
                equipments: new ProbaCollection($targets),
                daedalus: $daedalus,
                date: $time,
            ),
            CycleIncidentEnum::DOOR_BLOCKED => $this->daedalusIncidentService->handleDoorBreak(
                doors: $targets,
                date: $time,
            ),
            CycleIncidentEnum::ANXIETY_ATTACK => $this->daedalusIncidentService->handlePanicCrisis(
                players: $targets,
                date: $time,
            ),
            CycleIncidentEnum::BOARD_DISEASE => $this->daedalusIncidentService->handleCrewDisease(
                players: $targets,
                date: $time,
            ),
            CycleIncidentEnum::ACCIDENT => $this->daedalusIncidentService->handleMetalPlates(
                players: $targets,
                date: $time,
            ),
            CycleIncidentEnum::ELECTROCUTION => $this->daedalusIncidentService->handleElectricArcEvents(
                rooms: $targets,
                date: $time,
            ),
            CycleIncidentEnum::PLANT_DISEASE => $this->daedalusIncidentService->handlePlantDisease(
                plants: $targets,
                daedalus: $daedalus,
                date: $time,
            ),
            default => throw new \LogicException("Incident type {$incident->name->value} not supported"),
        };
    }

    private function isPrevented(Daedalus $daedalus, \DateTime $time): bool
    {
        if ($daedalus->isFilling()) {
            return true;
        }

        return $this->randomFloat->generateBetween(0, 1) > $daedalus->getIncidentPoints() / self::INCIDENT_POINTS_THRESHOLD;
    }

    private function dispatchIncidents(Daedalus $daedalus, \DateTime $time): void
    {
        while ($daedalus->getIncidentPoints() > 0) {
            $incidents = $this->getAvailableIncidentsForDaedalus($daedalus);
            if ($incidents->isEmpty()) {
                break;
            }

            $incident = $this->getRandomIncidentToDispatch($incidents);
            $this->triggerIncidentForDaedalus($incident, $daedalus, $time);
            $daedalus->removeIncidentPoints($incident->cost);
        }
    }

    private function getAvailableIncidentsForDaedalus(Daedalus $daedalus): CycleIncidentCollection
    {
        $incidents = new CycleIncidentCollection();
        foreach (CycleIncidentEnum::cases() as $incidentName) {
            if ($this->daedalusCannotAffordIncident($daedalus, $incidentName)) {
                continue;
            }

            $targets = match ($incidentName->getTarget()) {
                Place::class => $this->getValidDaedalusRoomsForIncident($daedalus, $incidentName),
                GameEquipment::class => $this->getValidDaedalusEquipmentForIncident($daedalus, $incidentName),
                Player::class => $this->getValidDaedalusPlayersForIncident($daedalus, $incidentName),
                'random_equipment' => $this->getWorkingEquipmentDistributionFromDaedalus($daedalus)->toArray(),
                'random_plants' => $this->getAllPlants($daedalus),
                default => throw new \LogicException("Incident type {$incidentName->value} not supported"),
            };

            if (\count($targets) > 0) {
                $incidents[] = new CycleIncident($incidentName, $targets);
            }
        }

        return $incidents;
    }

    private function getRandomIncidentToDispatch(CycleIncidentCollection $incidents): CycleIncident
    {
        $weights = $incidents->getWeights();
        $selectedIncident = CycleIncidentEnum::from($this->probaCollectionRandomElement->generateFrom($weights));

        return $incidents->getByNameOrThrow($selectedIncident);
    }

    private function daedalusCannotAffordIncident(Daedalus $daedalus, CycleIncidentEnum $incident): bool
    {
        return $daedalus->getIncidentPoints() < $incident->getCost();
    }

    private function handleStartingFire(CycleIncident $incident, Daedalus $daedalus, \DateTime $time): void
    {
        // assign one random room as the origin of the fire
        $this->daedalusIncidentService->handleFireEvents($incident->targets, $daedalus, $time);

        // assign X more rooms to be put on fire around the first one if any is available
        for ($i = self::STARTING_FIRE_EXTRA; $i > 0; --$i) {
            $targets = $this->getValidDaedalusRoomsForExtraFire($daedalus);
            if (\count($targets) === 0) {
                return;
            }
            $this->daedalusIncidentService->handleFireEvents($targets, $daedalus, $time);
        }
    }

    /**
     * @return Player[]
     */
    private function getValidDaedalusPlayersForIncident(Daedalus $daedalus, CycleIncidentEnum $incidentName): array
    {
        return match ($incidentName) {
            CycleIncidentEnum::ACCIDENT => $daedalus->getAlivePlayers()->getAllInRoom()->getAllWithoutStatus(PlayerStatusEnum::SELECTED_FOR_STEEL_PLATE)->toArray(),
            CycleIncidentEnum::ANXIETY_ATTACK => $daedalus->getAlivePlayers()->getHumanPlayer()->getAllWithoutStatus(PlayerStatusEnum::SELECTED_FOR_ANXIETY_ATTACK)->toArray(),
            CycleIncidentEnum::BOARD_DISEASE => $daedalus->getAlivePlayers()->getHumanPlayer()->getAllWithoutStatus(PlayerStatusEnum::SELECTED_FOR_BOARD_DISEASE)->toArray(),
            default => throw new \LogicException("Incident type {$incidentName->toString()} not supported"),
        };
    }

    private function getValidDaedalusRoomsForIncident(Daedalus $daedalus, CycleIncidentEnum $incidentName): array
    {
        return match ($incidentName) {
            CycleIncidentEnum::ELECTROCUTION => $daedalus->getRooms()->getAllWithoutStatus(PlaceStatusEnum::SELECTED_FOR_ELECTROCUTION->toString())->toArray(),
            CycleIncidentEnum::FIRE_START => $this->getValidDaedalusRoomsForStartingFire($daedalus),
            CycleIncidentEnum::FIRE_EXTRA => $this->getValidDaedalusRoomsForExtraFire($daedalus),
            CycleIncidentEnum::JOLT => $daedalus->getRooms()->getAllWithAlivePlayers()->getAllWithoutStatus(PlaceStatusEnum::SELECTED_FOR_JOLT->toString())->toArray(),
            default => throw new \LogicException("Incident type {$incidentName->toString()} not supported"),
        };
    }

    /**
     * Fire incident are supposed to create fires in group. This one grab all the rooms not on fire to be later used as a starting point.
     *
     * @return array<string, int>
     */
    private function getValidDaedalusRoomsForStartingFire(Daedalus $daedalus): array
    {
        $fires = $daedalus->getRooms()->getAllWithStatus(PlaceStatusEnum::SELECTED_FOR_FIRE->toString());

        if ($fires->isEmpty()) {
            /** @var string[] $roomNames */
            $roomNames = $daedalus->getRooms()->getAllWithoutStatus(StatusEnum::FIRE)->map(static fn (Place $place) => $place->getName())->toArray();

            return array_fill_keys(
                $roomNames,
                self::FIRE_ORIGIN_PARENT_CHARGE
            );
        }

        // if already a room selected for fire then we don't want this incident to work
        return [];
    }

    /**
     * Fire incident are supposed to create fires in group. This one only select rooms connected to one already selected.
     *
     * @return array<string, int>
     */
    private function getValidDaedalusRoomsForExtraFire(Daedalus $daedalus): array
    {
        // If no previous room has been selected for fire we don't want this incident to work until that happen
        $fires = $daedalus->getRooms()->getAllWithStatus(PlaceStatusEnum::SELECTED_FOR_FIRE->toString());

        if ($fires->isEmpty()) {
            return [];
        }

        // else we map each candidate room to the charge of the selected room it would spread from.
        $targets = [];

        foreach ($fires as $room) {
            $adjacentRooms = $room->getAdjacentRoomsAsPlaceCollection()
                ->getAllInsideDaedalus()
                ->getAllWithoutStatus(StatusEnum::FIRE)
                ->getAllWithoutStatus(PlaceStatusEnum::SELECTED_FOR_FIRE->toString());

            if ($adjacentRooms->isEmpty()) {
                continue;
            }

            // we store in the charge the distance from the origin
            $selectedForFireStatus = $room->getChargeStatusByNameOrThrow(PlaceStatusEnum::SELECTED_FOR_FIRE->toString());

            foreach ($adjacentRooms as $newTarget) {
                // if room adjacent to multiple room already selected, we want to keep the lowest distance
                $originalCharge = $targets[$newTarget->getName()] ?? null;
                if ($originalCharge === null || $originalCharge > $selectedForFireStatus->getCharge()) {
                    $targets[$newTarget->getName()] = $selectedForFireStatus->getCharge();
                }
            }
        }

        return $targets;
    }

    /**
     * @return GameEquipment[]
     */
    private function getValidDaedalusEquipmentForIncident(Daedalus $daedalus, CycleIncidentEnum $incidentName): array
    {
        return match ($incidentName) {
            CycleIncidentEnum::DOOR_BLOCKED => $this->getBreakableDoorsFromDaedalus($daedalus),
            CycleIncidentEnum::FUEL_LEAK => $this->getAllWorkingDaedalusEquipmentByName($daedalus, EquipmentEnum::FUEL_TANK),
            CycleIncidentEnum::OXYGEN_LEAK => $this->getAllWorkingDaedalusEquipmentByName($daedalus, EquipmentEnum::OXYGEN_TANK),
            default => throw new \LogicException("Incident type {$incidentName->toString()} not supported"),
        };
    }

    /**
     * @return GameEquipment[]
     */
    private function getAllWorkingDaedalusEquipmentByName(Daedalus $daedalus, string $equipmentName): array
    {
        $tanks = $this->gameEquipmentRepository->findByNameAndDaedalus($equipmentName, $daedalus);

        return array_filter($tanks, static fn (GameEquipment $tank) => !$tank->isBroken());
    }

    private function getWorkingEquipmentDistributionFromDaedalus(Daedalus $daedalus): ProbaCollection
    {
        $equipmentBreakRateDistribution = $daedalus
            ->getGameConfig()
            ->getDifficultyConfig()
            ->getEquipmentBreakRateDistribution();

        $absentEquipments = [];

        /** @var string $equipmentName */
        foreach ($equipmentBreakRateDistribution as $equipmentName => $probability) {
            /** @var array<int, GameEquipment> $equipments */
            $equipments = $this->gameEquipmentRepository->findByNameAndDaedalus($equipmentName, $daedalus);
            // first, remove equipment which not present on the daedalus
            if (empty($equipments)) {
                $absentEquipments[] = $equipmentName;

                continue;
            }

            // then, remove equipment which is already broken or patrol ships in space battle
            foreach ($equipments as $equipment) {
                if ($equipment->isBroken() || $equipment->isInSpaceBattle()) {
                    $absentEquipments[] = $equipmentName;
                }
            }
        }

        return $equipmentBreakRateDistribution->withdrawElements($absentEquipments);
    }

    private function getAllPlants(Daedalus $daedalus): array
    {
        // return an empty array to prevent the use of the incident if it is still in cooldown.
        if ($daedalus->hasStatus(DaedalusStatusEnum::DISEASE_INCIDENT_COOLDOWN)) {
            return [];
        }

        return $this->gameEquipmentRepository->findByNamesAndDaedalus(GamePlantEnum::getAll(), $daedalus);
    }

    /**
     * @return Door[]
     */
    private function getBreakableDoorsFromDaedalus(Daedalus $daedalus): array
    {
        $criteria = new GameEquipmentCriteria($daedalus);
        $criteria->setInstanceOf([Door::class]);

        $daedalusDoors = $this->gameEquipmentRepository->findByCriteria($criteria);

        return array_filter($daedalusDoors, static fn (Door $door) => !$door->isBroken());
    }
}
