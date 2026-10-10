<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Daedalus\Listener;

use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class EquipmentCreatedSubscriberCest extends AbstractFunctionalTest
{
    private GameEquipmentServiceInterface $gameEquipmentService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->gameEquipmentService = $I->grabService(GameEquipmentServiceInterface::class);
    }

    public function shouldIncrementStarmapFragmentsFoundWhenAStarmapFragmentIsCreated(FunctionalTester $I): void
    {
        // when two starmap fragments are created
        $this->whenItemIsCreated(ItemEnum::STARMAP_FRAGMENT);
        $this->whenItemIsCreated(ItemEnum::STARMAP_FRAGMENT);

        // then the starmap fragments found counter should be 2
        $I->assertEquals(2, $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->getStarmapFragmentsFound());
    }

    public function shouldNotIncrementStarmapFragmentsFoundWhenAnotherItemIsCreated(FunctionalTester $I): void
    {
        // when another item is created
        $this->whenItemIsCreated(ItemEnum::METAL_SCRAPS);

        // then the starmap fragments found counter should be 0
        $I->assertEquals(0, $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->getStarmapFragmentsFound());
    }

    private function whenItemIsCreated(string $itemName): void
    {
        $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: $itemName,
            equipmentHolder: $this->player->getPlace(),
            reasons: [],
            time: new \DateTime(),
        );
    }
}
