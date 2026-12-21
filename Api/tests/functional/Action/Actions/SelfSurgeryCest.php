<?php

declare(strict_types=1);

namespace Mush\tests\functional\Action\Actions;

use Mush\Achievement\Enum\StatisticEnum;
use Mush\Achievement\Repository\PendingStatisticRepositoryInterface;
use Mush\Action\Actions\SelfSurgery;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Enum\ActionImpossibleCauseEnum;
use Mush\Disease\Enum\DiseaseEnum;
use Mush\Disease\Enum\InjuryEnum;
use Mush\Disease\Service\PlayerDiseaseServiceInterface;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Player\Entity\Player;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class SelfSurgeryCest extends AbstractFunctionalTest
{
    private ActionConfig $actionConfig;
    private SelfSurgery $surgery;
    private PlayerDiseaseServiceInterface $playerDiseaseService;

    private PendingStatisticRepositoryInterface $pendingStatisticRepository;

    private GameEquipment $surgeryPlot;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->actionConfig = $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::SELF_SURGERY->value]);
        $this->surgery = $I->grabService(SelfSurgery::class);
        $this->playerDiseaseService = $I->grabService(PlayerDiseaseServiceInterface::class);

        $this->pendingStatisticRepository = $I->grabService(PendingStatisticRepositoryInterface::class);

        $this->surgeryPlot = $this->createEquipment(EquipmentEnum::SURGERY_PLOT, $this->kuanTi->getPlace());
    }

    public function shouldNotBeVisibleIfTargetIsNotInjured(FunctionalTester $I): void
    {
        $this->givenKuanTiIsLaidDown();

        $this->whenTheActionIsLoaded();

        $this->thenActionShouldNotBeExecutableWithMessage(ActionImpossibleCauseEnum::HEAL_NO_INJURY, $I);
    }

    public function shouldNotBeExecutableIfPlayerIsNotLaidDown(FunctionalTester $I): void
    {
        $this->givenKuanTiIsInjured();

        $this->whenTheActionIsLoaded();

        $this->thenActionShouldNotBeExecutableWithMessage(ActionImpossibleCauseEnum::SURGERY_NOT_LYING_DOWN, $I);
    }

    public function testSelfSurgerySuccess(FunctionalTester $I): void
    {
        $this->givenKuanTiIsInjured();

        $this->givenKuanTiIsLaidDown();

        $this->givenSurgeryFailRateIs(0);

        $this->givenSurgeryCriticalRateIs(0);

        $this->whenKuanTiTryToDoSurgery($I);

        $this->thenKuanTiShouldNotHaveAnyInjury($I);

        $I->assertEquals(
            expected: 1,
            actual: $this->pendingStatisticRepository->findByNameUserIdAndClosedDaedalusIdOrNull(
                StatisticEnum::SURGEON,
                $this->kuanTi->getUser()->getId(),
                $this->daedalus->getDaedalusInfo()->getClosedDaedalus()->getId()
            )?->getCount(),
        );
    }

    public function testSelfSurgeryFail(FunctionalTester $I): void
    {
        $this->givenKuanTiIsInjured();

        $this->givenKuanTiIsLaidDown();

        $this->givenSurgeryFailRateIs(100);

        $this->givenSurgeryCriticalRateIs(0);

        $this->whenKuanTiTryToDoSurgery($I);

        $this->thenKuanTiShouldHaveAnInjury($I);

        $this->thenKuanTiShouldHaveASepsis($I);

        $I->assertEquals(
            expected: 1,
            actual: $this->pendingStatisticRepository->findByNameUserIdAndClosedDaedalusIdOrNull(
                StatisticEnum::BUTCHER,
                $this->kuanTi->getUser()->getId(),
                $this->daedalus->getDaedalusInfo()->getClosedDaedalus()->getId()
            )?->getCount(),
        );
    }

    public function shouldGiveTriumphOnCriticalSuccess(FunctionalTester $I): void
    {
        $this->givenKuanTiIsInjured();

        $this->givenKuanTiIsLaidDown();

        $this->givenSurgeryFailRateIs(0);

        $this->givenSurgeryCriticalRateIs(100);

        $this->whenKuanTiTryToDoSurgery($I);

        $this->thenPlayerShouldHaveTriumph(5, $this->kuanTi, $I);
    }

    private function givenKuanTiIsInjured(): void
    {
        $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: InjuryEnum::BROKEN_FINGER->toString(),
            player: $this->kuanTi,
        );
    }

    private function givenKuanTiIsLaidDown(): void
    {
        $this->statusService->createStatusFromName(
            statusName: PlayerStatusEnum::LYING_DOWN,
            holder: $this->kuanTi,
            tags: [],
            time: new \DateTime(),
        );
    }

    private function givenSurgeryFailRateIs(int $failRate): void
    {
        $this->actionConfig->setOutputQuantity($failRate);
    }

    private function givenSurgeryCriticalRateIs(int $criticalRate): void
    {
        $this->actionConfig->setCriticalRate($criticalRate);
    }

    private function whenTheActionIsLoaded(): void
    {
        $this->surgery->loadParameters(
            actionConfig: $this->actionConfig,
            actionProvider: $this->surgeryPlot,
            player: $this->kuanTi,
            target: $this->surgeryPlot
        );
    }

    private function whenKuanTiTryToDoSurgery(FunctionalTester $I): void
    {
        $this->whenTheActionIsLoaded();
        $I->assertNull($this->surgery->cannotExecuteReason());
        $this->surgery->execute();
    }

    private function thenActionShouldNotBeExecutableWithMessage(string $message, FunctionalTester $I): void
    {
        $I->assertEquals($message, $this->surgery->cannotExecuteReason());
    }

    private function thenKuanTiShouldNotHaveAnyInjury(FunctionalTester $I): void
    {
        $I->assertFalse($this->kuanTi->hasMedicalConditionByName(InjuryEnum::BROKEN_FINGER->toString()));
    }

    private function thenKuanTiShouldHaveAnInjury(FunctionalTester $I): void
    {
        $I->assertTrue($this->kuanTi->hasMedicalConditionByName(InjuryEnum::BROKEN_FINGER->toString()));
    }

    private function thenKuanTiShouldHaveASepsis(FunctionalTester $I): void
    {
        $I->assertTrue($this->kuanTi->hasMedicalConditionByName(DiseaseEnum::SEPSIS->toString()), 'Kuan Ti should have sepsis');
    }

    private function thenPlayerShouldHaveTriumph(int $quantity, Player $player, FunctionalTester $I): void
    {
        $I->assertEquals($quantity, $player->getTriumph());
    }
}
