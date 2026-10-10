<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Daedalus\Listener;

use Mush\Action\Actions\Shoot;
use Mush\Action\Actions\ShootEquipment;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Enum\ActionEnum;
use Mush\Equipment\Entity\GameItem;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class RocketLaunchedSubscriberCest extends AbstractFunctionalTest
{
    private ActionConfig $shootConfig;
    private ActionConfig $shootEquipmentConfig;
    private Shoot $shoot;
    private ShootEquipment $shootEquipment;
    private GameEquipmentServiceInterface $gameEquipmentService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->shootConfig = $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::SHOOT]);
        $this->shootEquipmentConfig = $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::SHOOT_EQUIPMENT]);
        $this->shoot = $I->grabService(Shoot::class);
        $this->shootEquipment = $I->grabService(ShootEquipment::class);
        $this->gameEquipmentService = $I->grabService(GameEquipmentServiceInterface::class);
    }

    public function shouldIncrementRocketLaunchedWhenShootingAPlayerWithRocketLauncher(FunctionalTester $I): void
    {
        // given Chun has a rocket launcher
        $rocketLauncher = $this->givenChunHasWeapon(ItemEnum::ROCKET_LAUNCHER);

        // when Chun shoots at Kuan Ti with it
        $this->whenChunShootsAtKuanTi($rocketLauncher);

        // then the rocket launched count should be 1
        $I->assertEquals(1, $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->getRocketLaunched());
    }

    public function shouldIncrementRocketLaunchedEvenWhenTheShotMisses(FunctionalTester $I): void
    {
        // given Chun has a rocket launcher which always misses
        $rocketLauncher = $this->givenChunHasWeapon(ItemEnum::ROCKET_LAUNCHER);
        $rocketLauncher->getWeaponMechanicOrThrow()->setBaseAccuracy(0);

        // when Chun shoots at Kuan Ti with it
        $this->whenChunShootsAtKuanTi($rocketLauncher);

        // then the rocket launched count should be 1
        $I->assertEquals(1, $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->getRocketLaunched());
    }

    public function shouldIncrementRocketLaunchedWhenShootingAPetWithRocketLauncher(FunctionalTester $I): void
    {
        // given Chun has a rocket launcher and Schrödinger is in the room
        $rocketLauncher = $this->givenChunHasWeapon(ItemEnum::ROCKET_LAUNCHER);
        $schrodinger = $this->givenSchrodingerIsInRoom();

        // when Chun shoots at Schrödinger with it
        $this->whenChunShootsAtPet($rocketLauncher, $schrodinger);

        // then the rocket launched count should be 1
        $I->assertEquals(1, $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->getRocketLaunched());
    }

    public function shouldNotIncrementRocketLaunchedWhenShootingWithAnotherWeapon(FunctionalTester $I): void
    {
        // given Chun has a blaster
        $blaster = $this->givenChunHasWeapon(ItemEnum::BLASTER);

        // when Chun shoots at Kuan Ti with it
        $this->whenChunShootsAtKuanTi($blaster);

        // then the rocket launched count should be 0
        $I->assertEquals(0, $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->getRocketLaunched());
    }

    private function givenChunHasWeapon(string $weaponName): GameItem
    {
        return $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: $weaponName,
            equipmentHolder: $this->chun,
            reasons: [],
            time: new \DateTime(),
        );
    }

    private function givenSchrodingerIsInRoom(): GameItem
    {
        return $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: ItemEnum::SCHRODINGER,
            equipmentHolder: $this->chun->getPlace(),
            reasons: [],
            time: new \DateTime(),
        );
    }

    private function whenChunShootsAtKuanTi(GameItem $weapon): void
    {
        $this->shoot->loadParameters(
            actionConfig: $this->shootConfig,
            actionProvider: $weapon,
            player: $this->chun,
            target: $this->kuanTi,
        );
        $this->shoot->execute();
    }

    private function whenChunShootsAtPet(GameItem $weapon, GameItem $pet): void
    {
        $this->shootEquipment->loadParameters(
            actionConfig: $this->shootEquipmentConfig,
            actionProvider: $weapon,
            player: $this->chun,
            target: $pet,
        );
        $this->shootEquipment->execute();
    }
}
