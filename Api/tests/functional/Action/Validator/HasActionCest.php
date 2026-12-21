<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Action\Validator;

use Mush\Action\Actions\AbstractAction;
use Mush\Action\Actions\Coffee;
use Mush\Action\Actions\Infect;
use Mush\Action\Actions\Repair;
use Mush\Action\Actions\Shoot;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Entity\ActionProviderInterface;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Validator\ClassConstraint;
use Mush\Action\Validator\HasAction;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\GearItemEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Player\Entity\Player;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * A client chooses the action config and the action provider: both must be checked.
 *
 * @internal
 */
final class HasActionCest extends AbstractFunctionalTest
{
    private ValidatorInterface $validator;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->validator = $I->grabService(ValidatorInterface::class);
    }

    public function shouldAllowUsingACoffeeMachineAsProvider(FunctionalTester $I): void
    {
        $coffeeMachine = $this->createEquipment(EquipmentEnum::COFFEE_MACHINE, $this->chun->getPlace());

        $coffee = $this->whenChunLoadsAction($I, Coffee::class, 'coffee', provider: $coffeeMachine, target: $coffeeMachine);

        $this->thenProviderShouldGrantTheAction($coffee, $I);
    }

    public function shouldNotAllowTheRoomToStandInForABrokenCoffeeMachine(FunctionalTester $I): void
    {
        $coffeeMachine = $this->createEquipment(EquipmentEnum::COFFEE_MACHINE, $this->chun->getPlace());
        $this->breakEquipment($coffeeMachine);

        $coffee = $this->whenChunLoadsAction($I, Coffee::class, 'coffee', provider: $this->chun->getPlace(), target: $coffeeMachine);

        $this->thenProviderShouldNotGrantTheAction($coffee, $I);
    }

    public function shouldAllowShootingWithACarriedWeapon(FunctionalTester $I): void
    {
        $blaster = $this->createEquipment(ItemEnum::BLASTER, $this->chun);

        $shoot = $this->whenChunLoadsAction($I, Shoot::class, 'shoot', provider: $blaster, target: $this->kuanTi);

        $this->thenProviderShouldGrantTheAction($shoot, $I);
    }

    public function shouldNotAllowShootingWithAWeaponLyingOnTheShelf(FunctionalTester $I): void
    {
        $blaster = $this->createEquipment(ItemEnum::BLASTER, $this->chun->getPlace());

        $shoot = $this->whenChunLoadsAction($I, Shoot::class, 'shoot', provider: $blaster, target: $this->kuanTi);

        $this->thenProviderShouldNotGrantTheAction($shoot, $I);
    }

    public function shouldAllowRepairingWithTheConfigOfTheEquipment(FunctionalTester $I): void
    {
        $map = $this->givenABrokenMagellanLiquidMap();

        $repair = $this->whenChunLoadsAction($I, Repair::class, 'repair_percent_1', provider: $map, target: $map);

        $this->thenProviderShouldGrantTheAction($repair, $I);
    }

    public function shouldNotAllowRepairingWithAnotherConfigOfTheSameAction(FunctionalTester $I): void
    {
        $map = $this->givenABrokenMagellanLiquidMap();

        $repair = $this->whenChunLoadsAction($I, Repair::class, 'repair_percent_25', provider: $map, target: $map);

        $this->thenProviderShouldNotGrantTheAction($repair, $I);
    }

    public function shouldAllowAPlayerToStandInForTheirOwnStatus(FunctionalTester $I): void
    {
        $this->convertPlayerToMush($I, $this->chun);

        $infect = $this->whenChunLoadsAction($I, Infect::class, ActionEnum::INFECT->value, provider: $this->chun, target: $this->kuanTi);

        $this->thenProviderShouldGrantTheAction($infect, $I);
    }

    public function shouldRefuseInfectionByAHumanWithoutCrashing(FunctionalTester $I): void
    {
        $this->convertPlayerToMush($I, $this->kuanTi);

        $infect = $this->whenChunLoadsAction(
            $I,
            Infect::class,
            ActionEnum::INFECT->value,
            provider: $this->kuanTi->getStatusByNameOrThrow(PlayerStatusEnum::MUSH),
            target: $this->kuanTi,
        );

        $I->assertNotNull($infect->cannotExecuteReason());
        $I->assertFalse($infect->isVisible());
    }

    private function givenABrokenMagellanLiquidMap(): GameEquipment
    {
        // The Magellan liquid map only grants repair_percent_1.
        $map = $this->createEquipment(GearItemEnum::MAGELLAN_LIQUID_MAP, $this->chun->getPlace());
        $this->breakEquipment($map);

        return $map;
    }

    /**
     * @template T of AbstractAction
     *
     * @param class-string<T> $actionClass
     *
     * @return T
     */
    private function whenChunLoadsAction(
        FunctionalTester $I,
        string $actionClass,
        string $actionConfigName,
        ActionProviderInterface $provider,
        GameEquipment|Player $target,
    ): AbstractAction {
        /** @var AbstractAction $action */
        $action = $I->grabService($actionClass);
        $action->loadParameters(
            actionConfig: $I->grabEntityFromRepository(ActionConfig::class, ['name' => $actionConfigName]),
            actionProvider: $provider,
            player: $this->chun,
            target: $target,
        );

        return $action;
    }

    private function thenProviderShouldGrantTheAction(AbstractAction $action, FunctionalTester $I): void
    {
        $I->assertFalse($this->isHasActionViolated($action), 'The HasAction constraint should be satisfied.');
    }

    private function thenProviderShouldNotGrantTheAction(AbstractAction $action, FunctionalTester $I): void
    {
        $I->assertTrue($this->isHasActionViolated($action), 'The HasAction constraint should be violated.');
        $I->assertFalse($action->isVisible(), 'The action should not be visible.');
    }

    private function isHasActionViolated(AbstractAction $action): bool
    {
        /** @var ConstraintViolationInterface $violation */
        foreach ($this->validator->validate($action, null, ClassConstraint::VISIBILITY) as $violation) {
            if ($violation->getConstraint() instanceof HasAction) {
                return true;
            }
        }

        return false;
    }
}
