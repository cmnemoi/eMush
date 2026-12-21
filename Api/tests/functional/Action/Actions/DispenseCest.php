<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Action\Actions;

use Mush\Action\Actions\Dispense;
use Mush\Action\Entity\Action;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Enum\ActionEnum;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\GameDrugEnum;
use Mush\Equipment\Listener\PlaceInitSubscriber;
use Mush\Place\Enum\RoomEnum;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class DispenseCest extends AbstractFunctionalTest
{
    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->createExtraPlace(RoomEnum::DISTILLER_INSIDE, $I, $this->daedalus);
    }

    public function testDispenseAction(FunctionalTester $I): void
    {
        // we start with zero medication inside the distiller since the init event is never called
        $lab = $this->chun->getPlace();
        $inside = $this->daedalus->getPlaceByNameOrThrow(RoomEnum::DISTILLER_INSIDE);

        // we create a distiller in the lab and a twinoid we can track inside the distiller
        $twinoid = $this->createEquipment(GameDrugEnum::TWINOID, $inside);
        $distiller = $this->createEquipment(EquipmentEnum::NARCOTIC_DISTILLER, $lab);

        // given chun is focused on the distiller
        $this->createStatusOn(PlayerStatusEnum::FOCUSED, $this->chun, $distiller);

        // when we execute the action
        $config = $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::DISPENSE->value]);
        $action = $I->grabService(Dispense::class);

        $action->loadParameters(
            $config,
            $twinoid,
            $this->chun,
            $twinoid
        );

        $I->assertNull($action->cannotExecuteReason());
        $action->execute();

        // the twinoid is now in the lab
        $I->assertTrue($twinoid->getPlace() === $lab);

        // and we have new medications inside the distiller
        $I->assertCount(PlaceInitSubscriber::DISTILLER_MEDICATION, $inside->getItems());
    }

    public function testDispenseActionFail(FunctionalTester $I): void
    {
        $lab = $this->chun->getPlace();

        // we create a distiller in the lab and a twinoid but this time, the twinoid is also in the lab
        $twinoid = $this->createEquipment(GameDrugEnum::TWINOID, $lab);
        $distiller = $this->createEquipment(EquipmentEnum::NARCOTIC_DISTILLER, $lab);

        // given chun is focused on the distiller
        $this->createStatusOn(PlayerStatusEnum::FOCUSED, $this->chun, $distiller);

        // then we load the action
        $config = $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::DISPENSE->value]);
        $action = $I->grabService(Dispense::class);

        $action->loadParameters(
            $config,
            $twinoid,
            $this->chun,
            $twinoid
        );

        // we can't execute since the medication is not inside the distiller
        $I->assertNotNull($action->cannotExecuteReason());
    }

    public function testDispenseActionFailTerminalNoCharge(FunctionalTester $I): void
    {
        // we start with zero medication inside the distiller since the init event is never called
        $lab = $this->chun->getPlace();
        $inside = $this->daedalus->getPlaceByNameOrThrow(RoomEnum::DISTILLER_INSIDE);

        // we create a distiller in the lab and a twinoid we can track inside the distiller
        $twinoid = $this->createEquipment(GameDrugEnum::TWINOID, $inside);
        $distiller = $this->createEquipment(EquipmentEnum::NARCOTIC_DISTILLER, $lab);

        // given chun is focused on the distiller
        $this->createStatusOn(PlayerStatusEnum::FOCUSED, $this->chun, $distiller);
        // given distiller have no charge
        $distiller->getChargeStatusByNameOrThrow(EquipmentStatusEnum::ELECTRIC_CHARGES)->setCharge(0);

        // then we load the action
        $config = $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::DISPENSE->value]);
        $action = $I->grabService(Dispense::class);

        $action->loadParameters(
            $config,
            $twinoid,
            $this->chun,
            $twinoid
        );

        // we can't execute the action because there is no charge
        $I->assertNotNull($action->cannotExecuteReason());
    }
}
