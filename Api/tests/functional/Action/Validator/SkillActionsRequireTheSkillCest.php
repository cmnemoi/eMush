<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Action\Validator;

use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Mush\Action\Actions\AbstractAction;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Entity\ActionProviderInterface;
use Mush\Action\Service\ActionStrategyService;
use Mush\Action\Validator\ClassConstraint;
use Mush\Action\Validator\HasSkill;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Game\Enum\CharacterEnum;
use Mush\Player\Entity\Player;
use Mush\RoomLog\Entity\LogParameterInterface;
use Mush\Skill\Enum\SkillEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * A client chooses the action provider: an action granted by a skill must check
 * that the right player has the skill, whatever provider is sent.
 *
 * @internal
 */
final class SkillActionsRequireTheSkillCest extends AbstractFunctionalTest
{
    private const string NO_TARGET = 'no_target';
    private const string PLAYER_TARGET = 'player';
    private const string INACTIVE_CAMERA_TARGET = 'inactive_camera';
    private const string INSTALLED_CAMERA_TARGET = 'installed_camera';
    private const string BIOS_TERMINAL_TARGET = 'bios_terminal';

    private ActionStrategyService $actionStrategyService;
    private ValidatorInterface $validator;
    private Player $andie;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->actionStrategyService = $I->grabService(ActionStrategyService::class);
        $this->validator = $I->grabService(ValidatorInterface::class);
        $this->andie = $this->addPlayerByCharacter($I, $this->daedalus, CharacterEnum::ANDIE);
        $this->convertPlayerToMush($I, $this->kuanTi);
    }

    #[DataProvider('actionsRequiringTheSkillOnThePlayerDataProvider')]
    public function skillOwnerShouldBeAbleToUseTheAction(FunctionalTester $I, Example $example): void
    {
        $this->givenKuanTiHasSkill($example['skill'], $I);

        $action = $this->whenLoadingAction(
            I: $I,
            actionConfigName: $example['actionConfig'],
            actionProvider: $this->kuanTi->getSkillByNameOrThrow($example['skill']),
            player: $this->kuanTi,
            target: $this->givenTarget($example['target']),
        );

        $this->thenSkillShouldNotBeMissing($action, $I);
    }

    #[DataProvider('actionsRequiringTheSkillOnThePlayerDataProvider')]
    public function playerShouldNotUseTheActionThroughAnotherPlayerSkill(FunctionalTester $I, Example $example): void
    {
        $this->givenKuanTiHasSkill($example['skill'], $I);

        $action = $this->whenLoadingAction(
            I: $I,
            actionConfigName: $example['actionConfig'],
            actionProvider: $this->kuanTi->getSkillByNameOrThrow($example['skill']),
            player: $this->chun,
            target: $this->givenTarget($example['target']),
        );

        $this->thenSkillShouldBeMissing($action, $I);
    }

    #[DataProvider('actionsRequiringTheSkillOnThePlayerDataProvider')]
    public function playerShouldNotUseTheActionThroughTheRoom(FunctionalTester $I, Example $example): void
    {
        $this->givenKuanTiHasSkill($example['skill'], $I);

        $action = $this->whenLoadingAction(
            I: $I,
            actionConfigName: $example['actionConfig'],
            actionProvider: $this->chun->getPlace(),
            player: $this->chun,
            target: $this->givenTarget($example['target']),
        );

        $this->thenSkillShouldBeMissing($action, $I);
    }

    #[DataProvider('actionsRequiringTheSkillOnThePlayerAndTargetingAPlayerDataProvider')]
    public function playerShouldNotUseTheSkillOfTheTargetAgainstThem(FunctionalTester $I, Example $example): void
    {
        $this->givenKuanTiHasSkill($example['skill'], $I);

        $action = $this->whenLoadingAction(
            I: $I,
            actionConfigName: $example['actionConfig'],
            actionProvider: $this->kuanTi->getSkillByNameOrThrow($example['skill']),
            player: $this->chun,
            target: $this->kuanTi,
        );

        $this->thenSkillShouldBeMissing($action, $I);
    }

    public function wrestlerShouldBeAbleToPutSomeoneThroughTheDoor(FunctionalTester $I): void
    {
        $this->givenKuanTiHasSkill(SkillEnum::WRESTLER, $I);

        $action = $this->whenLoadingAction(
            I: $I,
            actionConfigName: 'put_through_door',
            actionProvider: $this->kuanTi->getSkillByNameOrThrow(SkillEnum::WRESTLER),
            player: $this->kuanTi,
            target: $this->andie,
        );

        $this->thenSkillShouldNotBeMissing($action, $I);
    }

    public function playerShouldChitchatWithAConfidentWithoutBeingOne(FunctionalTester $I): void
    {
        $this->givenKuanTiHasSkill(SkillEnum::CONFIDENT, $I);

        $action = $this->whenLoadingAction(
            I: $I,
            actionConfigName: 'chitchat',
            actionProvider: $this->kuanTi->getSkillByNameOrThrow(SkillEnum::CONFIDENT),
            player: $this->chun,
            target: $this->kuanTi,
        );

        $this->thenSkillShouldNotBeMissing($action, $I);
    }

    public function playerShouldNotChitchatWithSomeoneWhoIsNotAConfident(FunctionalTester $I): void
    {
        $this->givenKuanTiHasSkill(SkillEnum::CONFIDENT, $I);

        $action = $this->whenLoadingAction(
            I: $I,
            actionConfigName: 'chitchat',
            actionProvider: $this->kuanTi->getSkillByNameOrThrow(SkillEnum::CONFIDENT),
            player: $this->chun,
            target: $this->andie,
        );

        $this->thenSkillShouldBeMissing($action, $I);
    }

    public function confidentShouldNotChitchatWithSomeoneWhoIsNotAConfident(FunctionalTester $I): void
    {
        $this->givenKuanTiHasSkill(SkillEnum::CONFIDENT, $I);

        $action = $this->whenLoadingAction(
            I: $I,
            actionConfigName: 'chitchat',
            actionProvider: $this->kuanTi->getSkillByNameOrThrow(SkillEnum::CONFIDENT),
            player: $this->kuanTi,
            target: $this->andie,
        );

        $this->thenSkillShouldBeMissing($action, $I);
    }

    public function playerShouldInstallACameraWithoutNimbleFingers(FunctionalTester $I): void
    {
        $camera = $this->givenTarget(self::INACTIVE_CAMERA_TARGET);

        $action = $this->whenLoadingAction(
            I: $I,
            actionConfigName: 'install_camera',
            actionProvider: $camera,
            player: $this->chun,
            target: $camera,
        );

        $this->thenSkillShouldNotBeMissing($action, $I);
    }

    public function playerShouldRemoveACameraWithoutNimbleFingers(FunctionalTester $I): void
    {
        $camera = $this->givenTarget(self::INSTALLED_CAMERA_TARGET);

        $action = $this->whenLoadingAction(
            I: $I,
            actionConfigName: 'remove_camera',
            actionProvider: $camera,
            player: $this->chun,
            target: $camera,
        );

        $this->thenSkillShouldNotBeMissing($action, $I);
    }

    private function actionsRequiringTheSkillOnThePlayerDataProvider(): array
    {
        return [
            ['actionConfig' => 'adapt_epigenetics', 'skill' => SkillEnum::EPIGENETICS, 'target' => self::NO_TARGET],
            ['actionConfig' => 'anathema', 'skill' => SkillEnum::VICTIMIZER, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'become_anonymous', 'skill' => SkillEnum::NINJA, 'target' => self::NO_TARGET],
            ['actionConfig' => 'become_genius', 'skill' => SkillEnum::GENIUS, 'target' => self::NO_TARGET],
            ['actionConfig' => 'boring_speech', 'skill' => SkillEnum::MOTIVATOR, 'target' => self::NO_TARGET],
            ['actionConfig' => 'bypass_terminal', 'skill' => SkillEnum::BYPASS, 'target' => self::BIOS_TERMINAL_TARGET],
            ['actionConfig' => 'ceasefire', 'skill' => SkillEnum::DIPLOMAT, 'target' => self::NO_TARGET],
            ['actionConfig' => 'comfort', 'skill' => SkillEnum::SHRINK, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'daunt', 'skill' => SkillEnum::INTIMIDATING, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'delog', 'skill' => SkillEnum::DEFACER, 'target' => self::NO_TARGET],
            ['actionConfig' => 'depress', 'skill' => SkillEnum::DISHEARTENING_CONTACT, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'door_sabotage', 'skill' => SkillEnum::DOORMAN, 'target' => self::NO_TARGET],
            ['actionConfig' => 'eat_spore', 'skill' => SkillEnum::PHAGOCYTE, 'target' => self::NO_TARGET],
            ['actionConfig' => 'exchange_body', 'skill' => SkillEnum::TRANSFER, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'extinguish_manually', 'skill' => SkillEnum::FIREFIGHTER, 'target' => self::NO_TARGET],
            ['actionConfig' => 'gen_metal', 'skill' => SkillEnum::SCRAPPER, 'target' => self::NO_TARGET],
            ['actionConfig' => 'give_nightmare', 'skill' => SkillEnum::NIGHTMARISH, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'install_camera_nimble_fingers', 'skill' => SkillEnum::NIMBLE_FINGERS, 'target' => self::INACTIVE_CAMERA_TARGET],
            ['actionConfig' => 'learn', 'skill' => SkillEnum::APPRENTICE, 'target' => self::NO_TARGET],
            ['actionConfig' => 'make_sick', 'skill' => SkillEnum::BACTEROPHILIAC, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'mass_ggeddon', 'skill' => SkillEnum::MASSIVE_MUSHIFICATION, 'target' => self::NO_TARGET],
            ['actionConfig' => 'motivational_speech', 'skill' => SkillEnum::LEADER, 'target' => self::NO_TARGET],
            ['actionConfig' => 'neron_depress', 'skill' => SkillEnum::NERON_DEPRESSION, 'target' => self::NO_TARGET],
            ['actionConfig' => 'premonition', 'skill' => SkillEnum::PRESENTIMENT, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'protect', 'skill' => SkillEnum::BODYGUARD, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'put_through_door', 'skill' => SkillEnum::SOLID, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'remove_camera_nimble_fingers', 'skill' => SkillEnum::NIMBLE_FINGERS, 'target' => self::INSTALLED_CAMERA_TARGET],
            ['actionConfig' => 'run_home', 'skill' => SkillEnum::U_TURN, 'target' => self::NO_TARGET],
            ['actionConfig' => 'sabotage_exploration', 'skill' => SkillEnum::TRAITOR, 'target' => self::NO_TARGET],
            ['actionConfig' => 'screw_talkie', 'skill' => SkillEnum::RADIO_PIRACY, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'slime_trap', 'skill' => SkillEnum::SLIMETRAP, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'spread_fire', 'skill' => SkillEnum::PYROMANIAC, 'target' => self::NO_TARGET],
            ['actionConfig' => 'surgery', 'skill' => SkillEnum::MEDIC, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'torture', 'skill' => SkillEnum::TORTURER, 'target' => self::PLAYER_TARGET],
            ['actionConfig' => 'trap_closet', 'skill' => SkillEnum::TRAPPER, 'target' => self::NO_TARGET],
        ];
    }

    private function actionsRequiringTheSkillOnThePlayerAndTargetingAPlayerDataProvider(): array
    {
        return array_values(array_filter(
            $this->actionsRequiringTheSkillOnThePlayerDataProvider(),
            static fn (array $example) => $example['target'] === self::PLAYER_TARGET,
        ));
    }

    private function givenKuanTiHasSkill(SkillEnum $skill, FunctionalTester $I): void
    {
        $this->addSkillToPlayer($skill, $I, $this->kuanTi);
    }

    private function givenTarget(string $targetKind): ?LogParameterInterface
    {
        $room = $this->chun->getPlace();

        return match ($targetKind) {
            self::NO_TARGET => null,
            self::PLAYER_TARGET => $this->andie,
            self::INACTIVE_CAMERA_TARGET => $this->createEquipment(ItemEnum::CAMERA_ITEM, $room),
            self::INSTALLED_CAMERA_TARGET => $this->createEquipment(EquipmentEnum::CAMERA_EQUIPMENT, $room),
            self::BIOS_TERMINAL_TARGET => $this->createEquipment(EquipmentEnum::BIOS_TERMINAL, $room),
            default => throw new \LogicException("Unknown target kind: {$targetKind}"),
        };
    }

    private function whenLoadingAction(
        FunctionalTester $I,
        string $actionConfigName,
        ActionProviderInterface $actionProvider,
        Player $player,
        ?LogParameterInterface $target,
    ): AbstractAction {
        /** @var ActionConfig $actionConfig */
        $actionConfig = $I->grabEntityFromRepository(ActionConfig::class, ['name' => $actionConfigName]);
        $action = $this->actionStrategyService->getAction($actionConfig->getActionName());
        if ($action === null) {
            throw new \LogicException("Action {$actionConfigName} is not implemented.");
        }

        $action->loadParameters(
            actionConfig: $actionConfig,
            actionProvider: $actionProvider,
            player: $player,
            target: $target,
        );

        return $action;
    }

    private function thenSkillShouldNotBeMissing(AbstractAction $action, FunctionalTester $I): void
    {
        $I->assertFalse($this->isSkillMissing($action), 'The HasSkill constraint should be satisfied.');
    }

    private function thenSkillShouldBeMissing(AbstractAction $action, FunctionalTester $I): void
    {
        $I->assertTrue($this->isSkillMissing($action), 'The HasSkill constraint should be violated.');
        $I->assertFalse($action->isVisible(), 'The action should not be visible.');
    }

    private function isSkillMissing(AbstractAction $action): bool
    {
        /** @var ConstraintViolationInterface $violation */
        foreach ($this->validator->validate($action, null, ClassConstraint::VISIBILITY) as $violation) {
            if ($violation->getConstraint() instanceof HasSkill) {
                return true;
            }
        }

        return false;
    }
}
