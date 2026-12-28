<?php

declare(strict_types=1);

namespace Mush\tests\functional\Equipment\Service;

use Mush\Equipment\Entity\Config\EquipmentConfig;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Place\Enum\RoomEnum;
use Mush\Player\Enum\EndCauseEnum;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class GameEquipmentServiceCest extends AbstractFunctionalTest
{
    private GameEquipmentServiceInterface $gameEquipmentService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->gameEquipmentService = $I->grabService(GameEquipmentServiceInterface::class);
    }

    public function shouldMovePatrolShipItemsInSpaceWhenDestroyed(FunctionalTester $I): void
    {
        $place = $this->createExtraPlace(RoomEnum::PATROL_SHIP_ALPHA_TAMARIN, $I, $this->daedalus);

        $patrolShipConfig = $I->grabEntityFromRepository(EquipmentConfig::class, ['equipmentName' => EquipmentEnum::PATROL_SHIP]);
        $ship = $this->patrolShip = $this->gameEquipmentService->createGameEquipment(
            equipmentConfig: $patrolShipConfig,
            holder: $place,
            reasons: [],
            time: new \DateTime(),
            patrolShipName: EquipmentEnum::PATROL_SHIP_ALPHA_TAMARIN,
        );

        $drone = $this->createEquipment(ItemEnum::SUPPORT_DRONE, $place);

        $this->gameEquipmentService->handlePatrolShipDestruction($ship, null, [EndCauseEnum::SUPER_NOVA]);

        $I->assertTrue($drone->getPlace()->getName() === RoomEnum::SPACE);
    }

    public function shouldNotBreakFirefighterDrone(FunctionalTester $I): void
    {
        // given I have a firefighter drone in the room
        $drone = $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: ItemEnum::SUPPORT_DRONE,
            equipmentHolder: $this->player->getPlace(),
            reasons: [],
            time: new \DateTime(),
        );
        $this->statusService->createStatusFromName(
            statusName: EquipmentStatusEnum::FIREFIGHTER_DRONE_UPGRADE,
            holder: $drone,
            tags: [],
            time: new \DateTime(),
        );

        // given fire has a 100% chance to break equipment
        $this->daedalus->getGameConfig()->getDifficultyConfig()->setEquipmentFireBreakRate(100);

        // when I try to break drone with fire
        $this->gameEquipmentService->handleBreakFire($drone, new \DateTime());

        // then the drone should not be broken
        $I->assertFalse($drone->isBroken());
    }
}
