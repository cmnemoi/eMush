<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Daedalus\Listener;

use Doctrine\Common\Collections\ArrayCollection;
use Mush\Equipment\Enum\GearItemEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Exploration\Enum\PlanetSectorEnum;
use Mush\Exploration\Event\PlanetSectorEvent;
use Mush\Game\Enum\CharacterEnum;
use Mush\Player\Entity\Player;
use Mush\Tests\AbstractExplorationTester;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class MankarogKilledSubscriberCest extends AbstractExplorationTester
{
    private GameEquipmentServiceInterface $gameEquipmentService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->gameEquipmentService = $I->grabService(GameEquipmentServiceInterface::class);
    }

    public function shouldIncrementMankarogKillCountWhenAMankarogIsDefeated(FunctionalTester $I): void
    {
        // given Derek can solo any fight
        $derek = $this->givenDerekCanSoloAnyFight($I);

        // when Derek fights a Mankarog
        $this->whenDerekExploresAFightSector($I, $derek, PlanetSectorEnum::MANKAROG, PlanetSectorEvent::FIGHT_MANKAROG);

        // then the Mankarog kill count should be 1
        $I->assertEquals(1, $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->getMankarogKillCount());
    }

    public function shouldNotIncrementMankarogKillCountWhenAnotherCreatureIsDefeated(FunctionalTester $I): void
    {
        // given Derek can solo any fight
        $derek = $this->givenDerekCanSoloAnyFight($I);

        // when Derek fights insects
        $this->whenDerekExploresAFightSector($I, $derek, PlanetSectorEnum::INSECT, PlanetSectorEvent::FIGHT_INSECT);

        // then the Mankarog kill count should be 0
        $I->assertEquals(0, $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->getMankarogKillCount());
    }

    private function givenDerekCanSoloAnyFight(FunctionalTester $I): Player
    {
        $derek = $this->addPlayerByCharacter($I, $this->daedalus, CharacterEnum::DEREK);

        $this->gameEquipmentService->createGameEquipmentFromName(
            ItemEnum::BLASTER,
            $derek,
            [],
            new \DateTime()
        )->getWeaponMechanicOrThrow()->setExpeditionBonus(99);

        $this->gameEquipmentService->createGameEquipmentFromName(
            GearItemEnum::SPACESUIT,
            $derek,
            [],
            new \DateTime()
        );

        return $derek;
    }

    private function whenDerekExploresAFightSector(FunctionalTester $I, Player $derek, string $sectorName, string $fightEvent): void
    {
        $planet = $this->createPlanet([$sectorName], $I);

        $this->setupPlanetSectorEvents(
            sectorName: $sectorName,
            events: [$fightEvent => 1],
        );

        $exploration = $this->createExploration($planet, new ArrayCollection([$derek]));
        $this->explorationService->dispatchExplorationEvent($exploration);
    }
}
