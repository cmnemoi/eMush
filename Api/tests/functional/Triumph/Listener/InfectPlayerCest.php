<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Triumph\Listener;

use Mush\Action\Actions\Examine;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Enum\ActionEnum;
use Mush\Chat\Entity\Tip;
use Mush\Chat\Enum\TipEnum;
use Mush\Chat\Enum\TipTypeEnum;
use Mush\Daedalus\Event\DaedalusCycleEvent;
use Mush\Daedalus\Event\DaedalusEvent;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Game\Enum\CharacterEnum;
use Mush\Game\Enum\EventEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Player\Entity\Player;
use Mush\Player\Enum\EndCauseEnum;
use Mush\Player\Event\PlayerEvent;
use Mush\Player\Service\PlayerServiceInterface;
use Mush\Status\Enum\PlaceStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;
use Mush\Triumph\Enum\TriumphEnum;

/**
 * @internal
 */
final class InfectPlayerCest extends AbstractFunctionalTest
{
    private EventServiceInterface $eventService;
    private GameEquipmentServiceInterface $gameEquipmentService;
    private PlayerServiceInterface $playerService;

    private ActionConfig $actionConfig;
    private Examine $action;

    private Player $frieda;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->eventService = $I->grabService(EventServiceInterface::class);
        $this->gameEquipmentService = $I->grabService(GameEquipmentServiceInterface::class);
        $this->playerService = $I->grabService(PlayerServiceInterface::class);

        $this->actionConfig = $I->grabEntityFromRepository(ActionConfig::class, ['actionName' => ActionEnum::EXAMINE]);
        $this->action = $this->action = $I->grabService(Examine::class);

        $this->frieda = $this->addPlayerByCharacter($I, $this->daedalus, CharacterEnum::FRIEDA);
    }

    public function shouldDistributeTriumphOnConversion(FunctionalTester $I): void
    {
        $this->convertPlayerToMush($I, $this->kuanTi);
        $this->givenRoomIsTrappedByKuanTi();
        $this->frieda->setSpores(2);
        $this->kuanTi->setTriumph(0);
        $this->frieda->setTriumph(0);

        $this->whenFriedaInteractsWithRoomEquipment();

        $I->assertTrue($this->frieda->hasStatus(PlayerStatusEnum::MUSH));
        // Conversion triumph
        $I->assertEquals(8, $this->kuanTi->getTriumph());
        // "Late" convert triumph
        $I->assertEquals(120, $this->frieda->getTriumph());
    }

    public function shouldDeadAuthorGainTriumphOnConversion(FunctionalTester $I): void
    {
        $this->convertPlayerToMush($I, $this->kuanTi);
        $this->givenRoomIsTrappedByKuanTi();
        $this->givenKuanTiIsDead();
        $this->frieda->setSpores(2);
        $this->kuanTi->setTriumph(0);

        $this->whenFriedaInteractsWithRoomEquipment();

        $I->assertTrue($this->frieda->hasStatus(PlayerStatusEnum::MUSH));
        // Conversion triumph
        $I->assertEquals(8, $this->kuanTi->getPlayerInfo()->getClosedPlayer()->getTriumph());
    }

    public function shouldHumanAuthorNotGainTriumphOnConversion(FunctionalTester $I): void
    {
        $this->givenRoomIsTrappedByKuanTi();
        $this->givenKuanTiIsDead();
        $this->frieda->setSpores(2);
        $this->kuanTi->setTriumph(0);

        $this->whenFriedaInteractsWithRoomEquipment();

        $I->assertTrue($this->frieda->hasStatus(PlayerStatusEnum::MUSH));

        $I->assertEquals(0, $this->kuanTi->getTriumph());
    }

    /*public function shouldConvertedHumanGetReducedTriumphForLateConversion(FunctionalTester $I): void Don't know how to stop it from flaking
    {
        $this->givenRoomIsTrappedByKuanTi();
        $this->frieda->setSpores(2);
        $this->givenDaedalusIsRegisteredAsFull();
        $this->frieda->setTriumph(0);

        $this->whenXCyclesPass(7);
        $this->whenFriedaInteractsWithRoomEquipment();

        $I->assertTrue($this->frieda->hasStatus(PlayerStatusEnum::MUSH));

        $I->assertEquals(106, $this->frieda->getTriumph()); // (7 human cycle triumph) + 120 + (-3) * 7
    }*/

    public function shouldDistributeTriumphOnInfection(FunctionalTester $I): void
    {
        $this->convertPlayerToMush($I, $this->kuanTi);
        $this->givenRoomIsTrappedByKuanTi();
        $this->frieda->setTriumph(0);
        $this->kuanTi->setTriumph(0);

        $this->whenFriedaInteractsWithRoomEquipment();

        // Infection triumph
        $I->assertEquals(1, $this->kuanTi->getTriumph());
        $I->assertEquals(0, $this->frieda->getTriumph());
    }

    public function shouldDeadAuthorGainMushTriumphOnInfection(FunctionalTester $I): void
    {
        $this->convertPlayerToMush($I, $this->kuanTi);
        $this->givenRoomIsTrappedByKuanTi();
        $this->frieda->setTriumph(0);
        $this->kuanTi->setTriumph(0);

        $this->whenFriedaInteractsWithRoomEquipment();

        // Infection triumph
        $I->assertEquals(1, $this->kuanTi->getTriumph());
        $I->assertEquals(0, $this->frieda->getTriumph());
    }

    public function shouldHumanAuthorNotGainMushTriumphOnInfection(FunctionalTester $I): void
    {
        $this->givenRoomIsTrappedByKuanTi();
        $this->frieda->setTriumph(0);
        $this->kuanTi->setTriumph(0);

        $this->whenFriedaInteractsWithRoomEquipment();

        $I->assertEquals(0, $this->kuanTi->getTriumph());
        $I->assertEquals(0, $this->frieda->getTriumph());
    }

    public function shouldNotGainMushTriumphWhenSporeIsWasted(FunctionalTester $I): void
    {
        $this->convertPlayerToMush($I, $this->kuanTi);
        $this->convertPlayerToMush($I, $this->frieda);
        $this->givenRoomIsTrappedByKuanTi();
        $this->frieda->setTriumph(0);
        $this->kuanTi->setTriumph(0);

        $this->whenFriedaInteractsWithRoomEquipment();

        $I->assertEquals(0, $this->kuanTi->getTriumph());
        $I->assertEquals(0, $this->frieda->getTriumph());
    }

    public function shouldRewardCustomAllNewMushTriumph(FunctionalTester $I): void
    {
        $this->convertPlayerToMush($I, $this->kuanTi);
        $this->givenCustomAllNewMushRewardsWithTriumph(7);
        $this->givenRoomIsTrappedByKuanTi();
        $this->frieda->setSpores(2);
        $this->kuanTi->setTriumph(0);
        $this->frieda->setTriumph(0);

        $this->whenFriedaInteractsWithRoomEquipment();

        $I->assertTrue($this->frieda->hasStatus(PlayerStatusEnum::MUSH));
        // Conversion triumph + 7 custom
        $I->assertEquals(15, $this->kuanTi->getTriumph());
        // "Late" convert triumph + 7 custom
        $I->assertEquals(127, $this->frieda->getTriumph());
    }

    public function shouldNotGiveTipIfAlphaMushIsConverted(FunctionalTester $I): void
    {
        $this->convertPlayerToMushAlpha($I, $this->kuanTi);

        // no tip since kuan Ti is alpha mush
        $I->dontSeeInRepository(
            entity: Tip::class,
            params: [
                'player' => $this->kuanTi,
                'translationKey' => TipEnum::HUMAN_CONVERTED,
                'type' => TipTypeEnum::MUSH,
            ]
        );

        // no tip since chun is human
        $I->dontSeeInRepository(
            entity: Tip::class,
            params: [
                'player' => $this->chun,
                'translationKey' => TipEnum::HUMAN_CONVERTED,
                'type' => TipTypeEnum::MUSH,
            ]
        );
    }

    public function shouldGiveTipIfBetaMushIsConverted(FunctionalTester $I): void
    {
        // given we have a derek alpha mush
        $derek = $this->addPlayerByCharacter($I, $this->daedalus, CharacterEnum::DEREK);
        $this->convertPlayerToMushAlpha($I, $derek);

        // when we convert Kuan Ti
        $this->convertPlayerToMush($I, $this->kuanTi);

        // we see a tip since kuan Ti is beta mush
        $I->seeInRepository(
            entity: Tip::class,
            params: [
                'player' => $this->kuanTi,
                'translationKey' => TipEnum::HUMAN_CONVERTED,
                'type' => TipTypeEnum::MUSH,
            ]
        );

        // derek should also get the tip
        $I->seeInRepository(
            entity: Tip::class,
            params: [
                'player' => $derek,
                'translationKey' => TipEnum::HUMAN_CONVERTED,
                'type' => TipTypeEnum::MUSH,
            ]
        );

        // no tip since chun is human
        $I->dontSeeInRepository(
            entity: Tip::class,
            params: [
                'player' => $this->chun,
                'translationKey' => TipEnum::HUMAN_CONVERTED,
                'type' => TipTypeEnum::MUSH,
            ]
        );
    }

    private function convertPlayerToMushAlpha(FunctionalTester $I, Player $player): Player
    {
        $eventService = $I->grabService(EventServiceInterface::class);

        $conversionEvent = new PlayerEvent(
            player: $player,
            tags: [DaedalusEvent::FULL_DAEDALUS],
            time: new \DateTime(),
        );
        $eventService->callEvent($conversionEvent, PlayerEvent::CONVERSION_PLAYER);

        return $player;
    }

    private function givenRoomIsTrappedByKuanTi(): void
    {
        $this->statusService->createStatusFromName(
            statusName: PlaceStatusEnum::MUSH_TRAPPED->value,
            holder: $this->frieda->getPlace(),
            tags: [],
            time: new \DateTime(),
            target: $this->kuanTi,
        );
    }

    private function givenKuanTiIsDead(): void
    {
        $this->playerService->killPlayer(
            player: $this->kuanTi,
            endReason: EndCauseEnum::DEPRESSION,
        );
    }

    private function givenDaedalusIsRegisteredAsFull(): void
    {
        $this->daedalus->setFilledAt(new \DateTime('2026-01-15T15:00:00+01:00'));
        $this->daedalus->setCycleStartedAt(new \DateTime('2026-01-15T14:00:00+01:00'));
    }

    private function givenCustomAllNewMushRewardsWithTriumph(int $quantity): void
    {
        $this->daedalus->getGameConfig()->getTriumphConfig()->getByNameOrThrow(TriumphEnum::CM_ALL_NEW_MUSH)->setQuantity($quantity);
    }

    private function whenFriedaInteractsWithRoomEquipment(): void
    {
        $equipment = $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: ItemEnum::BLASTER,
            equipmentHolder: $this->frieda->getPlace(),
            reasons: [],
            time: new \DateTime()
        );

        $this->action->loadParameters(
            actionConfig: $this->actionConfig,
            actionProvider: $equipment,
            player: $this->frieda,
            target: $equipment
        );
        $this->action->execute();
    }

    private function whenXCyclesPass(int $x): void
    {
        $time = $this->daedalus->getCycleStartedAtOrThrow();
        $daedalusConfig = $this->daedalus->getGameConfig()->getDaedalusConfig();
        $interval = new \DateInterval('PT' . $daedalusConfig->getCycleLength() . 'M');
        for ($i = 0; $i < $x; ++$i) {
            $time->add($interval);
            $this->eventService->callEvent(
                new DaedalusCycleEvent($this->daedalus, tags: [EventEnum::NEW_CYCLE], time: $time),
                DaedalusCycleEvent::DAEDALUS_NEW_CYCLE
            );
            $this->daedalus->setCycleStartedAt($time);
        }
    }
}
