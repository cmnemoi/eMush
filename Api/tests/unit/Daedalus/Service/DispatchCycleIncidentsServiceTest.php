<?php

declare(strict_types=1);

namespace Mush\Daedalus\tests\unit\Service;

use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Enum\CycleIncidentEnum;
use Mush\Daedalus\Factory\DaedalusFactory;
use Mush\Daedalus\Service\DaedalusIncidentServiceInterface;
use Mush\Daedalus\Service\DispatchCycleIncidentsService;
use Mush\Equipment\ConfigData\EquipmentConfigData;
use Mush\Equipment\Entity\Config\EquipmentConfig;
use Mush\Equipment\Entity\Door;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\GamePlantEnum;
use Mush\Equipment\Factory\GameEquipmentFactory;
use Mush\Equipment\Repository\InMemoryGameEquipmentRepository;
use Mush\Game\Enum\CharacterEnum;
use Mush\Game\Enum\GameStatusEnum;
use Mush\Game\Service\Random\FakeProbaCollectionRandomElementService;
use Mush\Game\Service\Random\FakeRandomFloatService;
use Mush\Place\Entity\Place;
use Mush\Place\Enum\DoorEnum;
use Mush\Place\Enum\PlaceTypeEnum;
use Mush\Place\Enum\RoomEnum;
use Mush\Player\Entity\Player;
use Mush\Player\Factory\PlayerFactory;
use Mush\Status\Enum\DaedalusStatusEnum;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Status\Enum\PlaceStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Status\Factory\StatusFactory;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class DispatchCycleIncidentsServiceTest extends TestCase
{
    private DispatchCycleIncidentsService $dispatchCycleIncidents;

    private DaedalusIncidentServiceInterface $daedalusIncidentService;
    private FakeProbaCollectionRandomElementService $probaCollectionRandomElement;
    private FakeRandomFloatService $randomFloat;

    private InMemoryGameEquipmentRepository $gameEquipmentRepository;

    private Daedalus $daedalus;
    private Place $lab;
    private Player $derek;

    /**
     * @before
     */
    protected function setUp(): void
    {
        $this->gameEquipmentRepository = new InMemoryGameEquipmentRepository();
        $this->daedalusIncidentService = \Mockery::mock(DaedalusIncidentServiceInterface::class);
        $this->probaCollectionRandomElement = new FakeProbaCollectionRandomElementService();
        $this->randomFloat = new FakeRandomFloatService();

        $this->dispatchCycleIncidents = new DispatchCycleIncidentsService(
            daedalusIncidentService: $this->daedalusIncidentService,
            gameEquipmentRepository: $this->gameEquipmentRepository,
            probaCollectionRandomElement: $this->probaCollectionRandomElement,
            randomFloat: $this->randomFloat,
        );

        $this->daedalus = DaedalusFactory::createDaedalus();
        $this->daedalus->getDaedalusInfo()->setGameStatus(GameStatusEnum::CURRENT);
        $this->lab = $this->daedalus->getPlaceByNameOrThrow(RoomEnum::LABORATORY);
        $this->lab->setType(PlaceTypeEnum::ROOM);

        $this->derek = PlayerFactory::createPlayerByNameAndPlace(CharacterEnum::DEREK, $this->lab);
    }

    /**
     * @after
     */
    protected function tearDown(): void
    {
        \Mockery::close();
    }

    public function testDispatchFireStartSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::FIRE_START);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::FIRE_START->getCost());

        $this->daedalusIncidentService->shouldReceive('handleFireEvents')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchFireStartFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::FIRE_START);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::FIRE_START->getCost());

        // lab already selected for fire
        StatusFactory::createStatusByNameForHolder(PlaceStatusEnum::SELECTED_FOR_FIRE->toString(), $this->lab);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident fire_start not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchFireExtraSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::FIRE_EXTRA);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::FIRE_EXTRA->getCost());

        // lab already selected for fire
        StatusFactory::createChargeStatusFromStatusName(PlaceStatusEnum::SELECTED_FOR_FIRE->toString(), $this->lab, 1);
        // but medlab exist
        $this->givenDoorBetweenLaboratoryAndMedlab($this->daedalus);

        $this->daedalusIncidentService->shouldReceive('handleFireEvents')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchFireExtraFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::FIRE_EXTRA);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::FIRE_EXTRA->getCost());

        // no room selected for fire

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident fire_extra not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchFireExtraFailIfNoRoomConnectedToOrigin(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::FIRE_EXTRA);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::FIRE_EXTRA->getCost());

        // given turret selected
        $turret = $this->givenNewTurretRoom($this->daedalus);
        StatusFactory::createChargeStatusFromStatusName(PlaceStatusEnum::SELECTED_FOR_FIRE->toString(), $turret, 1);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident fire_extra not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchOxygenSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::OXYGEN_LEAK);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::OXYGEN_LEAK->getCost());

        $this->givenEquipmentInLaboratory($this->daedalus, EquipmentEnum::OXYGEN_TANK);

        $this->daedalusIncidentService->shouldReceive('handleOxygenTankBreak')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchOxygenFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::OXYGEN_LEAK);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::OXYGEN_LEAK->getCost());

        $tank = $this->givenEquipmentInLaboratory($this->daedalus, EquipmentEnum::OXYGEN_TANK);

        // oxygen tank already broken
        StatusFactory::createStatusByNameForHolder(EquipmentStatusEnum::BROKEN, $tank);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident oxygen_leak not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchFuelSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::FUEL_LEAK);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::FUEL_LEAK->getCost());

        $this->givenEquipmentInLaboratory($this->daedalus, EquipmentEnum::FUEL_TANK);

        $this->daedalusIncidentService->shouldReceive('handleFuelTankBreak')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchFuelFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::FUEL_LEAK);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::FUEL_LEAK->getCost());

        $tank = $this->givenEquipmentInLaboratory($this->daedalus, EquipmentEnum::FUEL_TANK);

        // fuel tank already broken
        StatusFactory::createStatusByNameForHolder(EquipmentStatusEnum::BROKEN, $tank);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident fuel_leak not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchElectrocutionSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::ELECTROCUTION);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::ELECTROCUTION->getCost());

        $this->daedalusIncidentService->shouldReceive('handleElectricArcEvents')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchElectrocutiontFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::ELECTROCUTION);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::ELECTROCUTION->getCost());

        // lab already selected for electrocution
        StatusFactory::createStatusByNameForHolder(PlaceStatusEnum::SELECTED_FOR_ELECTROCUTION->toString(), $this->lab);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident electrocution not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchJoltSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::JOLT);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::JOLT->getCost());

        $this->daedalusIncidentService->shouldReceive('handleTremorEvents')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchJoltFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::JOLT);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::JOLT->getCost());

        // lab already selected for jolt
        StatusFactory::createStatusByNameForHolder(PlaceStatusEnum::SELECTED_FOR_JOLT->toString(), $this->lab);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident jolt not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchAccidentSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::ACCIDENT);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::ACCIDENT->getCost());

        $this->daedalusIncidentService->shouldReceive('handleMetalPlates')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchAccidentFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::ACCIDENT);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::ACCIDENT->getCost());

        // derek already selected for steel plate
        StatusFactory::createStatusByNameForHolder(PlayerStatusEnum::SELECTED_FOR_STEEL_PLATE, $this->derek);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident accident not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchPanicAttackSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::ANXIETY_ATTACK);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::ANXIETY_ATTACK->getCost());

        $this->daedalusIncidentService->shouldReceive('handlePanicCrisis')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchPanicAttackFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::ANXIETY_ATTACK);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::ANXIETY_ATTACK->getCost());

        // derek already selected for plate
        StatusFactory::createStatusByNameForHolder(PlayerStatusEnum::SELECTED_FOR_ANXIETY_ATTACK, $this->derek);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident anxiety_attack not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchPanicAttackFailMush(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::ANXIETY_ATTACK);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::ANXIETY_ATTACK->getCost());

        // derek is mush
        StatusFactory::createStatusByNameForHolder(PlayerStatusEnum::MUSH, $this->derek);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident anxiety_attack not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchDiseaseSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::BOARD_DISEASE);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::BOARD_DISEASE->getCost());

        $this->daedalusIncidentService->shouldReceive('handleCrewDisease')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchDiseaseFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::BOARD_DISEASE);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::BOARD_DISEASE->getCost());

        // derek already selected for receiving a disease
        StatusFactory::createStatusByNameForHolder(PlayerStatusEnum::SELECTED_FOR_BOARD_DISEASE, $this->derek);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident board_disease not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchEquipmentFailureSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::EQUIPMENT_FAILURE);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::EQUIPMENT_FAILURE->getCost());

        $this->givenEquipmentInLaboratory($this->daedalus, EquipmentEnum::CAMERA_EQUIPMENT);

        $this->daedalusIncidentService->shouldReceive('handleEquipmentBreak')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchEquipmentFailureFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::EQUIPMENT_FAILURE);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::EQUIPMENT_FAILURE->getCost());

        $camera = $this->givenEquipmentInLaboratory($this->daedalus, EquipmentEnum::CAMERA_EQUIPMENT);

        // camera already broken
        StatusFactory::createStatusByNameForHolder(EquipmentStatusEnum::BROKEN, $camera);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident equipment_failure not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchPlantDiseaseSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::PLANT_DISEASE);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::PLANT_DISEASE->getCost());

        $this->givenEquipmentInLaboratory($this->daedalus, GamePlantEnum::BANANA_TREE);

        $this->daedalusIncidentService->shouldReceive('handlePlantDisease')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchPlantDiseaseFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::PLANT_DISEASE);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::PLANT_DISEASE->getCost());

        $this->givenEquipmentInLaboratory($this->daedalus, GamePlantEnum::BANANA_TREE);

        // daedalus already dispatched a disease incident
        StatusFactory::createStatusByNameForHolder(DaedalusStatusEnum::DISEASE_INCIDENT_COOLDOWN, $this->daedalus);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident plant_disease not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchBrokenDoorSuccess(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::DOOR_BLOCKED);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::DOOR_BLOCKED->getCost());

        $this->givenDoorBetweenLaboratoryAndMedlab($this->daedalus);

        $this->daedalusIncidentService->shouldReceive('handleDoorBreak')->once();

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    public function testDispatchBrokenDoorFail(): void
    {
        $this->givenSelectedIncidentIs(CycleIncidentEnum::DOOR_BLOCKED);
        $this->daedalus->addIncidentPoints(CycleIncidentEnum::DOOR_BLOCKED->getCost());

        $door = $this->givenDoorBetweenLaboratoryAndMedlab($this->daedalus);

        // door already broken
        StatusFactory::createStatusByNameForHolder(EquipmentStatusEnum::BROKEN, $door);

        self::expectException(\LogicException::class);
        self::expectExceptionMessage('Incident door_blocked not found');

        $this->dispatchCycleIncidents->execute($this->daedalus, new \DateTime());
    }

    private function givenSelectedIncidentIs(CycleIncidentEnum $incident): void
    {
        $this->probaCollectionRandomElement->setResult($incident->value);
    }

    private function givenDoorBetweenLaboratoryAndMedlab(Daedalus $daedalus): Door
    {
        $door = Door::createFromRooms(
            $daedalus->getPlaceByNameOrThrow(RoomEnum::LABORATORY),
            Place::createRoomByNameInDaedalus(RoomEnum::MEDLAB, $daedalus)
        );
        $door->setName(DoorEnum::MEDLAB_LABORATORY);
        $door->setEquipment(EquipmentConfig::fromConfigData(EquipmentConfigData::getByEquipmentName(EquipmentEnum::DOOR)));
        $this->gameEquipmentRepository->save($door);

        return $door;
    }

    private function givenNewTurretRoom(Daedalus $daedalus): Place
    {
        return Place::createRoomByNameInDaedalus(RoomEnum::REAR_BRAVO_TURRET, $daedalus);
    }

    private function givenEquipmentInLaboratory(Daedalus $daedalus, string $equipmentName): GameEquipment
    {
        $equipment = GameEquipmentFactory::createEquipmentByNameForHolder(
            name: $equipmentName,
            holder: $daedalus->getPlaceByNameOrThrow(RoomEnum::LABORATORY)
        );
        $this->gameEquipmentRepository->save($equipment);

        return $equipment;
    }
}
