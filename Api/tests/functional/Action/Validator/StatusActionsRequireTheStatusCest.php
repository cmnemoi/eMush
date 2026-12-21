<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Action\Validator;

use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Mush\Action\Actions\AbstractAction;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Entity\ActionProviderInterface;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Service\ActionStrategyService;
use Mush\Action\Validator\ClassConstraint;
use Mush\Action\Validator\HasAction;
use Mush\Action\Validator\HasStatus;
use Mush\Game\Enum\CharacterEnum;
use Mush\Player\Entity\Player;
use Mush\Status\Entity\Status;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * A client chooses the action provider: an action granted by a status must check
 * that the acting player has the status, whatever provider is sent.
 *
 * @internal
 */
final class StatusActionsRequireTheStatusCest extends AbstractFunctionalTest
{
    private ActionStrategyService $actionStrategyService;
    private ValidatorInterface $validator;
    private Player $andie;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->actionStrategyService = $I->grabService(ActionStrategyService::class);
        $this->validator = $I->grabService(ValidatorInterface::class);
        $this->andie = $this->addPlayerByCharacter($I, $this->daedalus, CharacterEnum::ANDIE);
    }

    #[DataProvider('actionsRequiringAStatusDataProvider')]
    public function statusOwnerShouldBeAbleToUseTheAction(FunctionalTester $I, Example $example): void
    {
        $status = $this->givenKuanTiHasStatus($example['status'], $I);

        $action = $this->whenLoadingAction($I, $example, actionProvider: $status, player: $this->kuanTi);

        $I->assertFalse($this->hasViolation($action, HasStatus::class), 'The HasStatus constraints should be satisfied.');
        $I->assertFalse($this->hasViolation($action, HasAction::class), 'The HasAction constraint should be satisfied.');
    }

    #[DataProvider('actionsRequiringAStatusDataProvider')]
    public function playerShouldNotUseTheActionThroughAnotherPlayerStatus(FunctionalTester $I, Example $example): void
    {
        $status = $this->givenKuanTiHasStatus($example['status'], $I);

        $action = $this->whenLoadingAction($I, $example, actionProvider: $status, player: $this->chun);

        $this->thenStatusShouldBeMissing($action, $I);
    }

    #[DataProvider('actionsRequiringAStatusDataProvider')]
    public function playerShouldNotUseTheActionThroughAnotherPlayer(FunctionalTester $I, Example $example): void
    {
        $this->givenKuanTiHasStatus($example['status'], $I);

        $action = $this->whenLoadingAction($I, $example, actionProvider: $this->kuanTi, player: $this->chun);

        $this->thenStatusShouldBeMissing($action, $I);
    }

    #[DataProvider('actionsRequiringAStatusDataProvider')]
    public function playerShouldNotUseTheActionThroughTheRoom(FunctionalTester $I, Example $example): void
    {
        $this->givenKuanTiHasStatus($example['status'], $I);

        $action = $this->whenLoadingAction($I, $example, actionProvider: $this->chun->getPlace(), player: $this->chun);

        $this->thenStatusShouldBeMissing($action, $I);
    }

    private function actionsRequiringAStatusDataProvider(): array
    {
        return [
            ['actionConfig' => ActionEnum::INFECT->value, 'status' => PlayerStatusEnum::MUSH, 'targetsAPlayer' => true],
            ['actionConfig' => ActionEnum::EXTRACT_SPORE->value, 'status' => PlayerStatusEnum::MUSH, 'targetsAPlayer' => false],
            ['actionConfig' => ActionEnum::GO_BERSERK->value, 'status' => PlayerStatusEnum::MUSH, 'targetsAPlayer' => false],
            ['actionConfig' => ActionEnum::GET_UP->value, 'status' => PlayerStatusEnum::LYING_DOWN, 'targetsAPlayer' => false],
            ['actionConfig' => ActionEnum::UNGAG->value, 'status' => PlayerStatusEnum::GAGGED, 'targetsAPlayer' => false],
        ];
    }

    private function givenKuanTiHasStatus(string $statusName, FunctionalTester $I): Status
    {
        if ($statusName === PlayerStatusEnum::MUSH) {
            $this->convertPlayerToMush($I, $this->kuanTi);

            return $this->kuanTi->getStatusByNameOrThrow(PlayerStatusEnum::MUSH);
        }

        return $this->createStatusOn($statusName, $this->kuanTi);
    }

    private function whenLoadingAction(
        FunctionalTester $I,
        Example $example,
        ActionProviderInterface $actionProvider,
        Player $player,
    ): AbstractAction {
        /** @var ActionConfig $actionConfig */
        $actionConfig = $I->grabEntityFromRepository(ActionConfig::class, ['name' => $example['actionConfig']]);
        $action = $this->actionStrategyService->getAction($actionConfig->getActionName());
        if ($action === null) {
            throw new \LogicException("Action {$example['actionConfig']} is not implemented.");
        }

        $action->loadParameters(
            actionConfig: $actionConfig,
            actionProvider: $actionProvider,
            player: $player,
            target: $example['targetsAPlayer'] ? $this->andie : null,
        );

        return $action;
    }

    private function thenStatusShouldBeMissing(AbstractAction $action, FunctionalTester $I): void
    {
        $I->assertTrue($this->hasViolation($action, HasStatus::class), 'A HasStatus constraint should be violated.');
        $I->assertFalse($action->isVisible(), 'The action should not be visible.');
    }

    /**
     * @param class-string $constraintClass
     */
    private function hasViolation(AbstractAction $action, string $constraintClass): bool
    {
        /** @var ConstraintViolationInterface $violation */
        foreach ($this->validator->validate($action, null, ClassConstraint::VISIBILITY) as $violation) {
            if ($violation->getConstraint() instanceof $constraintClass) {
                return true;
            }
        }

        return false;
    }
}
