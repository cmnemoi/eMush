<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Disease\Service;

use Mush\Action\Enum\ActionEnum;
use Mush\Chat\Entity\Tip;
use Mush\Chat\Enum\TipEnum;
use Mush\Chat\Enum\TipTypeEnum;
use Mush\Chat\Repository\TipRepositoryInterface;
use Mush\Disease\Enum\DiseaseEnum;
use Mush\Disease\Enum\DisorderEnum;
use Mush\Disease\Enum\InjuryEnum;
use Mush\Disease\Service\PlayerDiseaseServiceInterface;
use Mush\Game\Enum\VisibilityEnum;
use Mush\RoomLog\Entity\RoomLog;
use Mush\RoomLog\Enum\LogEnum;
use Mush\Status\Entity\ChargeStatus;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class PlayerDiseaseServiceCest extends AbstractFunctionalTest
{
    private PlayerDiseaseServiceInterface $playerDiseaseService;
    private TipRepositoryInterface $tipRepository;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->playerDiseaseService = $I->grabService(PlayerDiseaseServiceInterface::class);
        $this->tipRepository = $I->grabService(TipRepositoryInterface::class);
    }

    public function testIncubatingDiseaseHealsSilentlyWhenPlayerTurnsOutMush(FunctionalTester $I): void
    {
        // given player has an incubating disease
        $disease = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::COLD->toString(),
            player: $this->player,
            reasons: [],
            delayMin: 1,
        );

        // given player turns out mush
        $this->statusService->createStatusFromName(
            statusName: PlayerStatusEnum::MUSH,
            holder: $this->player,
            tags: [],
            time: new \DateTime(),
        );

        // when I call handleNewCycle on the disease
        $this->playerDiseaseService->handleNewCycle($disease, new \DateTime());

        // then the disease should heal silently
        $I->assertNull($this->player->getMedicalConditionByName(DiseaseEnum::COLD->toString()));

        $I->grabEntityFromRepository(
            RoomLog::class,
            [
                'place' => $this->player->getPlace()->getLogName(),
                'playerInfo' => $this->player->getPlayerInfo(),
                'log' => LogEnum::DISEASE_CURED,
                'visibility' => VisibilityEnum::HIDDEN,
            ]
        );
    }

    public function testCuringDiseaseShouldNotPrintLogTreatedDisease(FunctionalTester $I): void
    {
        // given player has a disease
        $disease = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::COLD->toString(),
            player: $this->chun,
            reasons: [],
        );

        // when I call handleNewCycle on the disease
        $this->playerDiseaseService->healDisease($this->chun, $disease, [ActionEnum::HEAL->value], new \DateTime(), VisibilityEnum::PUBLIC);

        // then the disease should heal
        $I->assertNull($this->player->getMedicalConditionByName(DiseaseEnum::COLD->toString()));

        $I->grabEntityFromRepository(
            RoomLog::class,
            [
                'place' => $this->chun->getPlace()->getLogName(),
                'playerInfo' => $this->chun->getPlayerInfo(),
                'log' => LogEnum::DISEASE_CURED_PLAYER,
                'visibility' => VisibilityEnum::PUBLIC,
            ]
        );

        $I->cantSeeInRepository(
            RoomLog::class,
            [
                'place' => $this->chun->getPlace()->getLogName(),
                'playerInfo' => $this->chun->getPlayerInfo(),
                'log' => LogEnum::DISEASE_TREATED_PLAYER,
                'visibility' => VisibilityEnum::PUBLIC,
            ]
        );
    }

    public function testSpontaneousDiseaseHealShouldPrintAPrivateLog(FunctionalTester $I): void
    {
        // given player has a disease
        $disease = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::COLD->toString(),
            player: $this->player,
            reasons: [],
        );

        // given the disease has 0 disease points, so it should heal spontaneously at cycle change
        $disease->setDuration(0);

        // when I call handleNewCycle on the disease
        $this->playerDiseaseService->handleNewCycle($disease, new \DateTime());

        // then I should see a private room log reporting the disease healing
        $I->grabEntityFromRepository(
            RoomLog::class,
            [
                'place' => $this->player->getPlace()->getLogName(),
                'playerInfo' => $this->player->getPlayerInfo(),
                'log' => LogEnum::DISEASE_CURED,
                'visibility' => VisibilityEnum::PRIVATE,
            ]
        );
    }

    public function testHandleDiseasesNewCycle(FunctionalTester $I): void
    {
        // given we have a normal disease
        $cold = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::COLD->toString(),
            player: $this->player,
            reasons: [],
        );
        $cold->getDiseaseConfig()->setNaturalHeal(true);
        $cold->setDuration(3);

        // given we have a normal disease which was medicated
        $flu = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::FLU->toString(),
            player: $this->player,
            reasons: [],
        );
        $flu->getDiseaseConfig()->setNaturalHeal(true);
        $flu->setDuration(3);
        $flu->setReceivedMedication(true);

        // given we have a disease set to not heal naturally
        $acidReflux = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::ACID_REFLUX->toString(),
            player: $this->player,
            reasons: [],
        );
        $acidReflux->getDiseaseConfig()->setNaturalHeal(false);
        $acidReflux->setDuration(3);

        // given we have a disease ready to be healed
        $fungicInfection = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::FUNGIC_INFECTION->toString(),
            player: $this->player,
            reasons: [],
        );
        $fungicInfection->getDiseaseConfig()->setNaturalHeal(true);
        $fungicInfection->setDuration(1);

        // given we have a normal disorder
        $crabism = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DisorderEnum::CRABISM->toString(),
            player: $this->player,
            reasons: [],
        );
        $crabism->getDiseaseConfig()->setNaturalHeal(true);
        $crabism->setDuration(3);

        // given we have a normal injury
        $brokenLegs = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: InjuryEnum::BROKEN_LEG->toString(),
            player: $this->player,
            reasons: [],
        );
        $brokenLegs->getDiseaseConfig()->setNaturalHeal(true); // to verify that it doesn't heal even if it is true
        $brokenLegs->setDuration(3);

        // when a new cycle happen
        $this->playerDiseaseService->handleNewCycleForPlayer($this->player, new \DateTime());

        $I->assertEquals(2, $cold->getDuration(), 'Disease should have lost 1 duration.');

        $I->assertEquals(1, $flu->getDuration(), 'Medicated disease should have lost 2 duration.');

        $I->assertEquals(3, $acidReflux->getDuration(), 'The disease should have not lost any duration.');

        $I->assertFalse($this->player->getMedicalConditions()->contains($fungicInfection), 'Disease should have healed.');

        $I->assertEquals(2, $crabism->getDuration(), 'Disorder should have lost 1 duration.');

        $I->assertEquals(3, $brokenLegs->getDuration(), 'Injuries should not loose any duration.');
    }

    public function testHandleDiseasesNewCycleWithHealthyFoodStatus(FunctionalTester $I): void
    {
        // given the player has the healthy food status
        /** @var ChargeStatus $status */
        $status = $this->createStatusOn(PlayerStatusEnum::HEALTHY_FOOD, $this->player);
        $status->setCharge(4);

        // given we have a normal disease
        $cold = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::COLD->toString(),
            player: $this->player,
            reasons: [],
        );
        $cold->getDiseaseConfig()->setNaturalHeal(true);
        $cold->setDuration(4);

        // given we have a normal disease which was medicated
        $flu = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::FLU->toString(),
            player: $this->player,
            reasons: [],
        );
        $flu->getDiseaseConfig()->setNaturalHeal(true);
        $flu->setDuration(4);
        $flu->setReceivedMedication(true);

        // when a new cycle happen
        $this->playerDiseaseService->handleNewCycleForPlayer($this->player, new \DateTime());

        $I->assertEquals(2, $cold->getDuration(), 'Disease should have lost 2 duration.');

        $I->assertEquals(1, $flu->getDuration(), 'Medicated disease should have lost 3 duration.');
    }

    public function testReceivingDiseaseGiveTip(FunctionalTester $I): void
    {
        $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::FLU->toString(),
            player: $this->player,
            reasons: [],
        );

        $controlTip = new Tip($this->player, TipEnum::DISEASE_RECEIVED, TipTypeEnum::GENERAL);

        $I->assertTrue($this->tipRepository->alreadyExist($controlTip));
    }

    public function testReceivingDisorderGiveTip(FunctionalTester $I): void
    {
        $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DisorderEnum::CRABISM->toString(),
            player: $this->player,
            reasons: [],
        );

        $controlTip = new Tip($this->player, TipEnum::DISORDER_RECEIVED, TipTypeEnum::GENERAL);

        $I->assertTrue($this->tipRepository->alreadyExist($controlTip));
    }

    public function testReceivingInjuryGiveTip(FunctionalTester $I): void
    {
        $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: InjuryEnum::BROKEN_RIBS->toString(),
            player: $this->player,
            reasons: [],
        );

        $controlTip = new Tip($this->player, TipEnum::INJURY_RECEIVED, TipTypeEnum::GENERAL);

        $I->assertTrue($this->tipRepository->alreadyExist($controlTip));
    }
}
