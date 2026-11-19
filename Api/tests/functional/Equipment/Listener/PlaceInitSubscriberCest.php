<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Equipment\Listener;

use Mush\Equipment\Enum\GameDrugEnum;
use Mush\Equipment\Listener\PlaceInitSubscriber;
use Mush\Game\Service\EventServiceInterface;
use Mush\Place\Entity\PlaceConfig;
use Mush\Place\Enum\RoomEnum;
use Mush\Place\Event\PlaceInitEvent;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class PlaceInitSubscriberCest extends AbstractFunctionalTest
{
    private EventServiceInterface $eventService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->eventService = $I->grabService(EventServiceInterface::class);
    }

    public function medlabShouldSpawnTheRightAmountOfMedication(FunctionalTester $I): void
    {
        // first we gather the name of all medication and diseases
        $medications = [];
        foreach (GameDrugEnum::getAll() as $medicationsName) {
            $medications[$medicationsName] = 0;
        }

        // next we create the medlab and we call the init event
        $medlab = $this->createExtraPlace(RoomEnum::MEDLAB, $I, $this->daedalus);
        $config = $this->daedalus->getDaedalusConfig()->getPlaceConfigs()
            ->filter(static fn (PlaceConfig $placeConfig) => $placeConfig->getPlaceName() === RoomEnum::MEDLAB)->first();

        $event = new PlaceInitEvent($medlab, $config, [], new \DateTime());

        $this->eventService->callEvent($event, PlaceInitEvent::NEW_PLACE);

        // then we count each medication that spawned in the lab
        foreach ($medlab->getEquipments() as $equipment) {
            if (\array_key_exists($equipment->getName(), $medications)) {
                ++$medications[$equipment->getName()];
            }
        }

        // and finally we check the number of unique medication, the total number of medication spawned and also the number of medication who did not spawn.
        $totalNumberOfMedication = 0;
        $uniqueNumberOfMedication = 0;
        $numberOfMedicationNotSpawned = 0;
        foreach ($medications as $medicationAmount) {
            if ($medicationAmount > 0) {
                ++$uniqueNumberOfMedication;
            } else {
                ++$numberOfMedicationNotSpawned;
            }
            $totalNumberOfMedication += $medicationAmount;
        }

        $I->assertEquals(PlaceInitSubscriber::STARTING_MEDICATION, $uniqueNumberOfMedication, 'Medlab should have a different amount of unique medication.');
        $I->assertEquals(PlaceInitSubscriber::STARTING_MEDICATION + PlaceInitSubscriber::EXTRA_MEDICATION, $totalNumberOfMedication, 'Medlab should have a different amount of medication.');
        $I->assertEquals(\count($medications) - PlaceInitSubscriber::STARTING_MEDICATION, $numberOfMedicationNotSpawned, 'Medlab should have a different amount of medication not spawned.');
    }
}
