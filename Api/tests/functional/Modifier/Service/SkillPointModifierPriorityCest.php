<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Modifier\Service;

use Mush\Action\Actions\AccessTerminal;
use Mush\Action\Actions\Participate;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Enum\ActionEnum;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Place\Enum\RoomEnum;
use Mush\Project\Enum\ProjectName;
use Mush\Skill\Enum\SkillEnum;
use Mush\Status\Enum\SkillPointsEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class SkillPointModifierPriorityCest extends AbstractFunctionalTest
{
    private GameEquipmentServiceInterface $gameEquipmentService;

    private GameEquipment $neronCore;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->gameEquipmentService = $I->grabService(GameEquipmentServiceInterface::class);
        $this->createExtraPlace(RoomEnum::NEXUS, $I, $this->daedalus);
    }

    public function shouldITDesignerApplyCorePointsOverITPoints(FunctionalTester $I): void
    {
        $this->givenPlayerIsITExpert($I);
        $this->givenPlayerIsDesigner($I);
        $this->givenRoomHasNeronCoreAccessedByPlayer($I);
        $this->whenPlayerAdvancesProject($I);
        $this->thenPlayerShouldHaveSkillPointsOfAmount(3, SkillPointsEnum::CORE_POINTS, $I);
        $this->thenPlayerShouldHaveSkillPointsOfAmount(4, SkillPointsEnum::COMPUTER_POINTS, $I);
    }

    public function shouldDesignerITApplyCorePointsOverITPoints(FunctionalTester $I): void
    {
        $this->givenPlayerIsDesigner($I);
        $this->givenPlayerIsITExpert($I);
        $this->givenRoomHasNeronCoreAccessedByPlayer($I);
        $this->whenPlayerAdvancesProject($I);
        $this->thenPlayerShouldHaveSkillPointsOfAmount(3, SkillPointsEnum::CORE_POINTS, $I);
        $this->thenPlayerShouldHaveSkillPointsOfAmount(4, SkillPointsEnum::COMPUTER_POINTS, $I);
    }

    public function shouldPolymathITApplyITPoints(FunctionalTester $I): void
    {
        $this->givenPlayerIsPolymath($I);
        $this->givenPlayerIsITExpert($I);
        $this->givenRoomHasNeronCoreAccessedByPlayer($I);
        $this->whenPlayerAdvancesProject($I);
        $this->thenPlayerShouldHaveITPointsOfAmount(5, $I);
    }

    public function shouldITPolymathApplyITPoints(FunctionalTester $I): void
    {
        $this->givenPlayerIsITExpert($I);
        $this->givenPlayerIsPolymath($I);
        $this->givenRoomHasNeronCoreAccessedByPlayer($I);
        $this->whenPlayerAdvancesProject($I);
        $this->thenPlayerShouldHaveITPointsOfAmount(5, $I);
    }

    public function shouldPolymathDesignerApplyCorePointsOverPolymathPoints(FunctionalTester $I): void
    {
        $this->givenPlayerIsPolymath($I);
        $this->givenPlayerIsDesigner($I);
        $this->givenRoomHasNeronCoreAccessedByPlayer($I);
        $this->whenPlayerAdvancesProject($I);
        $this->thenPlayerShouldHaveSkillPointsOfAmount(2, SkillPointsEnum::COMPUTER_POINTS, $I);
        $this->thenPlayerShouldHaveSkillPointsOfAmount(3, SkillPointsEnum::CORE_POINTS, $I);
    }

    public function shouldDesignerPolymathApplyCorePointsOverPolymathPoints(FunctionalTester $I): void
    {
        $this->givenPlayerIsDesigner($I);
        $this->givenPlayerIsPolymath($I);
        $this->givenRoomHasNeronCoreAccessedByPlayer($I);
        $this->whenPlayerAdvancesProject($I);
        $this->thenPlayerShouldHaveSkillPointsOfAmount(2, SkillPointsEnum::COMPUTER_POINTS, $I);
        $this->thenPlayerShouldHaveSkillPointsOfAmount(3, SkillPointsEnum::CORE_POINTS, $I);
    }

    private function givenRoomHasNeronCoreAccessedByPlayer(FunctionalTester $I): void
    {
        $this->neronCore = $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: EquipmentEnum::NERON_CORE,
            equipmentHolder: $this->chun->getPlace(),
            reasons: [],
            time: new \DateTime(),
        );

        $accessTerminal = $I->grabService(AccessTerminal::class);
        $accessTerminalConfig = $I->grabEntityFromRepository(ActionConfig::class, ['actionName' => ActionEnum::ACCESS_TERMINAL]);
        $accessTerminal->loadParameters(
            actionConfig: $accessTerminalConfig,
            actionProvider: $this->neronCore,
            player: $this->player,
            target: $this->neronCore
        );
        $accessTerminal->execute();
    }

    private function givenPlayerIsITExpert(FunctionalTester $I): void
    {
        $this->addSkillToPlayer(SkillEnum::IT_EXPERT, $I, $this->player);
    }

    private function givenPlayerIsDesigner(FunctionalTester $I): void
    {
        $this->addSkillToPlayer(SkillEnum::CONCEPTOR, $I, $this->player);
    }

    private function givenPlayerIsPolymath(FunctionalTester $I): void
    {
        $this->addSkillToPlayer(SkillEnum::POLYMATH, $I, $this->player);
    }

    private function whenPlayerAdvancesProject(FunctionalTester $I): void
    {
        $project = $this->daedalus->getProjectByName(ProjectName::TRAIL_REDUCER);
        $project->propose();

        $participateAction = $I->grabService(Participate::class);
        $participateActionConfig = $I->grabEntityFromRepository(ActionConfig::class, ['actionName' => ActionEnum::PARTICIPATE]);
        $participateAction->loadParameters(
            actionConfig: $participateActionConfig,
            actionProvider: $this->neronCore,
            player: $this->player,
            target: $project
        );
        $participateAction->execute();
    }

    private function thenPlayerShouldHaveSkillPointsOfAmount(int $expectedQuantity, SkillPointsEnum $skillPoint, FunctionalTester $I): void
    {
        $skillPointStatus = $this->player->getChargeStatusByNameOrThrow($skillPoint->toString());
        $skillPointQuantity = $skillPointStatus->getCharge();
        $I->assertEquals(
            expected: $expectedQuantity,
            actual: $skillPointQuantity,
            message: "Expected {$expectedQuantity} {$skillPointStatus->getName()}, got {$skillPointQuantity}"
        );
    }

    private function thenPlayerShouldHaveITPointsOfAmount(int $expectedQuantity, FunctionalTester $I): void
    {
        $computerPoints = $this->player->getChargeStatusByName(SkillPointsEnum::COMPUTER_POINTS->toString())?->getCharge();
        $I->assertEquals(
            expected: $expectedQuantity,
            actual: $computerPoints,
            message: "Expected {$expectedQuantity} IT points, got {$computerPoints}"
        );
    }
}
