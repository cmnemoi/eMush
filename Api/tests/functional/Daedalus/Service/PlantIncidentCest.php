<?php

declare(strict_types=1);

namespace Mush\Daedalus\Tests\Functional\Event;

use Mush\Daedalus\Service\DaedalusIncidentServiceInterface;
use Mush\Equipment\Enum\GamePlantEnum;
use Mush\Equipment\Event\EquipmentCycleEvent;
use Mush\Game\Enum\EventEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Place\Enum\RoomEnum;
use Mush\Project\Enum\ProjectName;
use Mush\RoomLog\Entity\RoomLog;
use Mush\RoomLog\Enum\PlantLogEnum;
use Mush\Status\Enum\DaedalusStatusEnum;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class PlantIncidentCest extends AbstractFunctionalTest
{
    private DaedalusIncidentServiceInterface $daedalusIncidentService;
    private EventServiceInterface $eventService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->daedalus->getGameConfig()->getDifficultyConfig()->setPlantDiseaseRate(100);

        $this->daedalusIncidentService = $I->grabService(DaedalusIncidentServiceInterface::class);
        $this->eventService = $I->grabService(EventServiceInterface::class);
    }

    public function plantDiseaseIncidentShouldMakePlantSick(FunctionalTester $I): void
    {
        // given 3 plants in laboratory
        $laboratory = $this->chun->getPlace();
        $plant1 = $this->createEquipment(GamePlantEnum::BANANA_TREE, $laboratory);
        $plant2 = $this->createEquipment(GamePlantEnum::BANANA_TREE, $laboratory);
        $plant3 = $this->createEquipment(GamePlantEnum::BANANA_TREE, $laboratory);

        $plants = [$plant1, $plant2, $plant3];

        // when the incident plant disease is used
        $this->daedalusIncidentService->handlePlantDisease($plants, $this->daedalus, new \DateTime());

        // we have the incident on cooldown and 3 plants with a disease
        $I->assertTrue($this->daedalus->hasStatus(DaedalusStatusEnum::DISEASE_INCIDENT_COOLDOWN));
        $I->assertTrue($plant1->hasStatus(EquipmentStatusEnum::PLANT_DISEASED));
        $I->assertTrue($plant2->hasStatus(EquipmentStatusEnum::PLANT_DISEASED));
        $I->assertTrue($plant3->hasStatus(EquipmentStatusEnum::PLANT_DISEASED));
    }

    public function plantDiseaseIncidentShouldNotMakePlantSickInGardenWithParasiteElimProject(FunctionalTester $I): void
    {
        $laboratory = $this->chun->getPlace();
        $garden = $this->createExtraPlace(RoomEnum::HYDROPONIC_GARDEN, $I, $this->daedalus);

        // given 1 plants in laboratory and 2 in garden
        $plant1 = $this->createEquipment(GamePlantEnum::BANANA_TREE, $laboratory);
        $plant2 = $this->createEquipment(GamePlantEnum::BANANA_TREE, $garden);
        $plant3 = $this->createEquipment(GamePlantEnum::BANANA_TREE, $garden);

        $plants = [$plant1, $plant2, $plant3];

        // given the project parasite elim is done
        $this->finishProject($this->daedalus->getProjectByName(ProjectName::PARASITE_ELIM), $this->chun, $I);

        // when the incident plant disease is used
        $this->daedalusIncidentService->handlePlantDisease($plants, $this->daedalus, new \DateTime());

        // we have the incident on cooldown and only the plant in the lab with a disease
        $I->assertTrue($this->daedalus->hasStatus(DaedalusStatusEnum::DISEASE_INCIDENT_COOLDOWN));
        $I->assertTrue($plant1->hasStatus(EquipmentStatusEnum::PLANT_DISEASED));
        $I->assertFalse($plant2->hasStatus(EquipmentStatusEnum::PLANT_DISEASED));
        $I->assertFalse($plant3->hasStatus(EquipmentStatusEnum::PLANT_DISEASED));
    }

    public function plantWithDiseaseDiesAfterTimerRunOut(FunctionalTester $I): void
    {
        $laboratory = $this->chun->getPlace();

        // given a plant with a disease in the lab.
        $plant1 = $this->createEquipment(GamePlantEnum::BANANA_TREE, $laboratory);
        $this->createStatusOn(EquipmentStatusEnum::PLANT_DISEASED, $plant1);

        $event = new EquipmentCycleEvent(
            $plant1,
            $plant1->getDaedalus(),
            [EventEnum::NEW_CYCLE],
            new \DateTime()
        );

        // given we trigger 4 cycle change on the plant
        $this->eventService->callEvent($event, EquipmentCycleEvent::EQUIPMENT_NEW_CYCLE);
        $this->eventService->callEvent($event, EquipmentCycleEvent::EQUIPMENT_NEW_CYCLE);
        $this->eventService->callEvent($event, EquipmentCycleEvent::EQUIPMENT_NEW_CYCLE);
        $this->eventService->callEvent($event, EquipmentCycleEvent::EQUIPMENT_NEW_CYCLE);

        // the plant die when the disease has run out of time
        $I->assertFalse($laboratory->hasEquipmentByName(GamePlantEnum::BANANA_TREE));
        // we see a public log
        $log = $I->grabEntityFromRepository(RoomLog::class, [
            'visibility' => 'public',
            'log' => PlantLogEnum::PLANT_DEATH,
        ]);

        // with the right parameters
        $I->assertArrayHasKey('item', $log->getParameters());
        $I->assertContains('banana_tree', $log->getParameters());
    }
}
