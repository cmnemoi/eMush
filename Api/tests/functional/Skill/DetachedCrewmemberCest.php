<?php

declare(strict_types=1);

namespace Mush\tests\functional\Skill;

use Mush\Action\Actions\AbstractAction;
use Mush\Action\Actions\AttemptAction;
use Mush\Action\Actions\Bond;
use Mush\Action\Actions\Hit;
use Mush\Action\Actions\Move;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Entity\ActionResult\Success;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Event\ActionEvent;
use Mush\Equipment\Entity\Config\EquipmentConfig;
use Mush\Equipment\Entity\Door;
use Mush\Game\Enum\EventEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Place\Entity\Place;
use Mush\Place\Enum\RoomEnum;
use Mush\Player\Entity\Player;
use Mush\Player\Enum\EndCauseEnum;
use Mush\Player\Event\PlayerCycleEvent;
use Mush\Player\Service\PlayerServiceInterface;
use Mush\Skill\Enum\SkillEnum;
use Mush\Status\Entity\ChargeStatus;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class DetachedCrewmemberCest extends AbstractFunctionalTest
{
    private EventServiceInterface $eventService;
    private PlayerServiceInterface $playerService;

    private ActionConfig $moveActionConfig;
    private Move $move;

    private Player $detachedCrewmember;
    private Player $otherCrewmember;
    private ChargeStatus $attemptDetachedStatus;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->eventService = $I->grabService(EventServiceInterface::class);
        $this->playerService = $I->grabService(PlayerServiceInterface::class);

        $this->moveActionConfig = $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::MOVE]);
        $this->move = $I->grabService(Move::class);

        $this->detachedCrewmember = $this->player;
        $this->otherCrewmember = $this->player2;

        $this->givenPlayerIsADetachedCrewmember($I);
        $this->givenLaboratoryIsLinkedToFrontCorridor($I);
    }

    public function shouldLoseMoralePointsWhenCrewmateDies(FunctionalTester $I): void
    {
        $this->givenPlayerHasMoralePoints(10);

        $this->whenCrewmateDies();

        $this->thenPlayerShouldHaveMoralePoints(9, $I);
    }

    public function shouldHaveAttemptDetachedStatus(FunctionalTester $I): void
    {
        $I->assertNotNull($this->attemptDetachedStatus);
        $I->assertEquals(0, $this->attemptDetachedStatus->getCharge());
    }

    public function shouldStayZeroChargesWhenCyclingWithAnotherCrewmemberInRoom(FunctionalTester $I): void
    {
        $this->givenAnotherCrewmemberInRoom($I);

        $this->whenPlayerGoesThroughCycleChange($this->detachedCrewmember);

        $this->thenAttemptDetachedStatusShouldHaveCharges(0, $I);
    }

    public function shouldIncrementChargesWhenCyclingAloneInRoom(FunctionalTester $I): void
    {
        $this->whenPlayerMovesTo(RoomEnum::FRONT_CORRIDOR, $this->otherCrewmember);

        $this->whenPlayerGoesThroughCycleChange($this->detachedCrewmember);

        $this->thenAttemptDetachedStatusShouldHaveCharges(1, $I);
    }

    public function shouldResetStatusWhenVisiting(FunctionalTester $I): void
    {
        $this->whenPlayerMovesTo(RoomEnum::FRONT_CORRIDOR, $this->detachedCrewmember);

        $this->givenAttemptDetachedStatusWithCharges(3);

        $this->whenPlayerMovesTo(RoomEnum::LABORATORY, $this->detachedCrewmember);

        $this->thenAttemptDetachedStatusShouldHaveCharges(0, $I);
    }

    public function shouldResetStatusWhenVisited(FunctionalTester $I): void
    {
        $this->whenPlayerMovesTo(RoomEnum::FRONT_CORRIDOR, $this->otherCrewmember);

        $this->givenAttemptDetachedStatusWithCharges(3);

        $this->whenPlayerMovesTo(RoomEnum::LABORATORY, $this->otherCrewmember);

        $this->thenAttemptDetachedStatusShouldHaveCharges(0, $I);
    }

    public function shouldNotResetStatusWhenWalkingAlone(FunctionalTester $I): void
    {
        $this->whenCrewmateDies();

        $this->givenAttemptDetachedStatusWithCharges(3);

        $this->whenPlayerMovesTo(RoomEnum::FRONT_CORRIDOR, $this->detachedCrewmember);

        $this->thenAttemptDetachedStatusShouldHaveCharges(3, $I);

        $this->whenPlayerMovesTo(RoomEnum::LABORATORY, $this->detachedCrewmember);

        $this->thenAttemptDetachedStatusShouldHaveCharges(3, $I);
    }

    public function shouldResetStatusOnSucceededAttempt(FunctionalTester $I): void
    {
        $attemptAction = $this->givenAttemptAction($I);
        $this->givenAttemptDetachedStatusWithCharges(3);

        $this->whenAttemptActionSucceeds($attemptAction);

        $this->thenAttemptDetachedStatusShouldHaveCharges(0, $I);
    }

    public function shouldNotResetOnGuaranteedAction(FunctionalTester $I): void
    {
        $action = $this->givenGuaranteedAction($I);
        $this->givenAttemptDetachedStatusWithCharges(3);

        $this->whenPerformingAction($action, $I);

        $this->thenAttemptDetachedStatusShouldHaveCharges(3, $I);
    }

    public function shouldNotResetStatusOnFailedAttempt(FunctionalTester $I): void
    {
        $attemptAction = $this->givenAttemptAction($I);
        $this->givenAttemptDetachedStatusWithCharges(3);

        $this->whenAttemptActionFails($attemptAction, $I);

        $this->thenAttemptDetachedStatusShouldHaveCharges(3, $I);
    }

    public function shouldBoostSuccessRate(FunctionalTester $I): void
    {
        $attemptAction = $this->givenAttemptAction($I);
        $this->givenBaseSuccessRateSetAt(48, $attemptAction);

        $this->thenActionSuccessRateShouldBe(48, $attemptAction, $I);

        $this->givenAttemptDetachedStatusWithCharges(2);

        // 48% * 1.25 ^ 2 = 75%
        $this->thenActionSuccessRateShouldBe(75, $attemptAction, $I);
    }

    public function shouldStackWithFailure(FunctionalTester $I): void
    {
        $attemptAction = $this->givenAttemptAction($I);

        $this->whenAttemptActionFails($attemptAction, $I);

        $this->givenBaseSuccessRateSetAt(48, $attemptAction);
        $this->givenAttemptDetachedStatusWithCharges(1);

        // 48% * 1.25 ^ (1 from failed attempt + 1 from status) = 48% * 1.25 ^ 2 = 75%
        $this->thenActionSuccessRateShouldBe(75, $attemptAction, $I);
    }

    private function givenPlayerIsADetachedCrewmember(FunctionalTester $I): void
    {
        $this->addSkillToPlayer(SkillEnum::DETACHED_CREWMEMBER, $I, $this->player);
        $this->attemptDetachedStatus = $this->player->getStatusByName(PlayerStatusEnum::ATTEMPT_DETACHED);
    }

    private function givenLaboratoryIsLinkedToFrontCorridor(FunctionalTester $I): void
    {
        $laboratory = $this->daedalus->getPlaceByNameOrThrow(RoomEnum::LABORATORY);
        $frontCorridor = $this->createExtraPlace(RoomEnum::FRONT_CORRIDOR, $I, $this->daedalus);

        $this->createDoorFromTo($laboratory, $frontCorridor, $I);
    }

    private function givenPlayerHasMoralePoints(int $moralePoints): void
    {
        $this->detachedCrewmember->setMoralPoint($moralePoints);
    }

    private function givenAnotherCrewmemberInRoom(FunctionalTester $I): void
    {
        $I->assertSame($this->detachedCrewmember->getPlace(), $this->otherCrewmember->getPlace());
    }

    private function givenAttemptDetachedStatusWithCharges(int $charges): void
    {
        $this->attemptDetachedStatus->setCharge($charges);
    }

    private function givenAttemptAction(FunctionalTester $I): AttemptAction
    {
        $hitActionConfig = $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::HIT]);
        $hit = $I->grabService(Hit::class);

        $hit->loadParameters(
            actionConfig: $hitActionConfig,
            actionProvider: $this->detachedCrewmember,
            player: $this->detachedCrewmember,
            target: $this->otherCrewmember,
        );

        return $hit;
    }

    private function givenGuaranteedAction(FunctionalTester $I): AbstractAction
    {
        $bondActionConfig = $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::BOND]);
        $bond = $I->grabService(Bond::class);

        $bond->loadParameters(
            actionConfig: $bondActionConfig,
            actionProvider: $this->detachedCrewmember,
            player: $this->detachedCrewmember,
            target: $this->otherCrewmember,
        );

        return $bond;
    }

    private function givenBaseSuccessRateSetAt(int $successRate, AttemptAction $action): void
    {
        $action->getActionConfig()->setSuccessRate($successRate);
    }

    private function whenCrewmateDies(): void
    {
        $this->playerService->killPlayer(
            player: $this->otherCrewmember,
            endReason: EndCauseEnum::INJURY,
            time: new \DateTime(),
        );
    }

    private function whenPlayerGoesThroughCycleChange(Player $player): void
    {
        $playerCycleEvent = new PlayerCycleEvent(
            player: $player,
            tags: [EventEnum::NEW_CYCLE],
            time: new \DateTime(),
        );
        $this->eventService->callEvent($playerCycleEvent, PlayerCycleEvent::PLAYER_NEW_CYCLE);
    }

    private function whenPlayerMovesTo(string $room, Player $player): void
    {
        $door = $player->getPlace()
            ->getDoors()
            ->filter(static fn (Door $door) => $door->getOtherRoom($player->getPlace())->getName() === $room)
            ->first();

        $this->move->loadParameters(
            actionConfig: $this->moveActionConfig,
            actionProvider: $door,
            player: $player,
            target: $door,
        );
        $this->move->execute();
    }

    private function whenAttemptActionSucceeds(AttemptAction $action): void
    {
        $actionConfig = $action->getActionConfig();

        // Since handle attempt doesn't work on success rate 100%, simulate the success event
        $resultActionEvent = new ActionEvent(
            actionConfig: $actionConfig,
            actionProvider: $this->detachedCrewmember,
            player: $this->detachedCrewmember,
            tags: [$actionConfig->getActionName()->toString()],
            actionTarget: $this->otherCrewmember
        );
        $resultActionEvent->setActionResult(new Success());
        $this->eventService->callEvent($resultActionEvent, ActionEvent::RESULT_ACTION);

        $this->statusService->handleAttempt(
            holder: $resultActionEvent->getAuthor(),
            actionName: $resultActionEvent->getActionName()->toString(),
            result: $resultActionEvent->getActionResultOrThrow(),
            tags: $resultActionEvent->getTags(),
            time: $resultActionEvent->getTime()
        );
    }

    private function whenPerformingAction(AbstractAction $action, FunctionalTester $I): void
    {
        $I->assertNull($action->cannotExecuteReason());
        $action->execute();
    }

    private function whenAttemptActionFails(AttemptAction $action, FunctionalTester $I): void
    {
        $action->getActionConfig()->setSuccessRate(0);
        $I->assertNull($action->cannotExecuteReason());
        $action->execute();
    }

    private function thenPlayerShouldHaveMoralePoints(int $expectedMoralePoints, FunctionalTester $I): void
    {
        $I->assertEquals($expectedMoralePoints, $this->player->getMoralPoint());
    }

    private function thenAttemptDetachedStatusShouldHaveCharges(int $expected, FunctionalTester $I): void
    {
        $I->assertEquals($expected, $this->attemptDetachedStatus->getCharge());
    }

    private function thenActionSuccessRateShouldBe(int $expected, AttemptAction $action, FunctionalTester $I): void
    {
        $I->assertEquals($expected, $action->getSuccessRate());
    }

    private function createDoorFromTo(Place $from, Place $to, FunctionalTester $I): void
    {
        $doorConfig = $I->grabEntityFromRepository(EquipmentConfig::class, ['name' => 'door_default']);
        $door = Door::createFromRooms($from, $to)->setEquipment($doorConfig);
        $I->haveInRepository($door);
    }
}
