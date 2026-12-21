<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Disease\Service;

use Doctrine\Common\Collections\ArrayCollection;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Entity\DaedalusInfo;
use Mush\Disease\Entity\Config\DiseaseCauseConfig;
use Mush\Disease\Entity\Config\DiseaseConfig;
use Mush\Disease\Entity\ConsumableDiseaseAttribute;
use Mush\Disease\Entity\PlayerDisease;
use Mush\Disease\Enum\DiseaseCauseEnum;
use Mush\Disease\Enum\DiseaseEnum;
use Mush\Disease\Enum\MedicalConditionTypeEnum;
use Mush\Disease\Service\ConsumableDiseaseServiceInterface;
use Mush\Disease\Service\DiseaseCauseServiceInterface;
use Mush\Disease\Service\PlayerDiseaseServiceInterface;
use Mush\Equipment\Enum\GameFruitEnum;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Game\Entity\GameConfig;
use Mush\Game\Entity\LocalizationConfig;
use Mush\Game\Enum\GameConfigEnum;
use Mush\Place\Entity\Place;
use Mush\Place\Enum\RoomEnum;
use Mush\Player\Entity\Config\CharacterConfig;
use Mush\Player\Entity\Player;
use Mush\Player\Entity\PlayerInfo;
use Mush\RoomLog\Entity\RoomLog;
use Mush\RoomLog\Enum\LogEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;
use Mush\User\Entity\User;

/**
 * @internal
 */
final class DiseaseCauseServiceCest extends AbstractFunctionalTest
{
    private DiseaseCauseServiceInterface $diseaseCauseService;
    private GameEquipmentServiceInterface $gameEquipmentService;
    private PlayerDiseaseServiceInterface $playerDiseaseService;
    private ConsumableDiseaseServiceInterface $consumableDiseaseService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->diseaseCauseService = $I->grabService(DiseaseCauseServiceInterface::class);
        $this->gameEquipmentService = $I->grabService(GameEquipmentServiceInterface::class);
        $this->playerDiseaseService = $I->grabService(PlayerDiseaseServiceInterface::class);
        $this->consumableDiseaseService = $I->grabService(ConsumableDiseaseServiceInterface::class);
    }

    public function testAddADiseaseFromCause(FunctionalTester $I): void
    {
        $diseaseConfig = new DiseaseConfig();
        $diseaseConfig
            ->setDiseaseName(DiseaseEnum::FOOD_POISONING->toString())
            ->buildName(GameConfigEnum::TEST);
        $I->haveInRepository($diseaseConfig);

        $diseaseCause = new DiseaseCauseConfig();
        $diseaseCause
            ->setCauseName(DiseaseCauseEnum::CYCLE)
            ->setDiseases([
                DiseaseEnum::FOOD_POISONING->toString() => 2,
            ])
            ->buildName(GameConfigEnum::TEST);
        $I->haveInRepository($diseaseCause);

        $diseaseCause2 = new DiseaseCauseConfig();
        $diseaseCause2
            ->setCauseName(DiseaseCauseEnum::PERISHED_FOOD)
            ->setDiseases(
                [DiseaseEnum::MUSH_ALLERGY->toString() => 1]
            )
            ->buildName(GameConfigEnum::TEST);
        $I->haveInRepository($diseaseCause2);

        /** @var GameConfig $gameConfig */
        $gameConfig = $I->have(GameConfig::class, [
            'diseaseCauseConfig' => new ArrayCollection([$diseaseCause, $diseaseCause2]),
            'diseaseConfig' => new ArrayCollection([$diseaseConfig]),
        ]);

        /** @var Daedalus $daedalus */
        $daedalus = $I->have(Daedalus::class);

        /** @var LocalizationConfig $localizationConfig */
        $localizationConfig = $I->have(LocalizationConfig::class, ['name' => 'test']);
        $daedalusInfo = new DaedalusInfo($daedalus, $gameConfig, $localizationConfig);
        $I->haveInRepository($daedalusInfo);

        /** @var Place $room */
        $room = $I->have(Place::class, ['name' => RoomEnum::LABORATORY, 'daedalus' => $daedalus]);

        /** @var CharacterConfig $characterConfig */
        $characterConfig = $I->have(CharacterConfig::class);

        /** @var Player $player */
        $player = $I->have(Player::class, [
            'place' => $room,
            'daedalus' => $daedalus,
        ]);
        $player->setPlayerVariables($characterConfig);

        /** @var User $user */
        $user = $I->have(User::class);
        $playerInfo = new PlayerInfo($player, $user, $characterConfig);

        $I->haveInRepository($playerInfo);
        $player->setPlayerInfo($playerInfo);
        $I->refreshEntities($player);

        $this->diseaseCauseService->handleDiseaseForCause(DiseaseCauseEnum::CYCLE, $player);

        $I->seeInRepository(PlayerDisease::class, [
            'player' => $player->getId(),
            'diseaseConfig' => $diseaseConfig,
        ]);
    }

    public function testHandleConsumableTreatDisease(FunctionalTester $I): void
    {
        // given player has a flu
        $flu = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::FLU->toString(),
            player: $this->player,
            reasons: [],
        );

        // given I have a fruit healing the flu
        $consumableDiseaseAttribute = new ConsumableDiseaseAttribute()
            ->setDisease(DiseaseEnum::FLU->toString())
            ->setType(MedicalConditionTypeEnum::CURE);

        $consumableDiseaseConfig = $this->consumableDiseaseService->findConsumableDiseases(GameFruitEnum::KUBINUS, $this->daedalus);
        $consumableDiseaseConfig->setDiseasesAttribute(new ArrayCollection([$consumableDiseaseAttribute]));

        $fluHealerFruit = $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: GameFruitEnum::KUBINUS,
            equipmentHolder: $this->player,
            reasons: [],
            time: new \DateTime(),
        );

        // when I call handleConsumable on the player
        $this->diseaseCauseService->handleConsumable($this->player, $fluHealerFruit);

        // then the flu is set to have received medication
        $I->assertTrue($flu->hasReceivedMedication());
        // then player see a private log
        $I->seeInRepository(RoomLog::class, ['playerInfo' => $this->player->getPlayerInfo(), 'log' => LogEnum::DISEASE_TREATED_DRUG]);
    }

    public function testHandleConsumableDoNotTreatIncubatingDisease(FunctionalTester $I): void
    {
        // given player has a incubating flu
        $flu = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: DiseaseEnum::FLU->toString(),
            player: $this->player,
            reasons: [],
            delayMin: 1,
            delayLength: 1
        );

        // given I have a fruit healing the flu
        $consumableDiseaseAttribute = new ConsumableDiseaseAttribute()
            ->setDisease(DiseaseEnum::FLU->toString())
            ->setType(MedicalConditionTypeEnum::CURE);

        $consumableDiseaseConfig = $this->consumableDiseaseService->findConsumableDiseases(GameFruitEnum::KUBINUS, $this->daedalus);
        $consumableDiseaseConfig->setDiseasesAttribute(new ArrayCollection([$consumableDiseaseAttribute]));

        $fluHealerFruit = $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: GameFruitEnum::KUBINUS,
            equipmentHolder: $this->player,
            reasons: [],
            time: new \DateTime(),
        );

        // when I call handleConsumable on the player
        $this->diseaseCauseService->handleConsumable($this->player, $fluHealerFruit);

        // then the flu is not set to have received medication
        $I->assertFalse($flu->hasReceivedMedication());
        // then player do not see a private log
        $I->dontSeeInRepository(RoomLog::class, ['playerInfo' => $this->player->getPlayerInfo(), 'log' => LogEnum::DISEASE_TREATED_DRUG]);
    }

    public function testHandleConsumableGiveHealthyStatus(FunctionalTester $I): void
    {
        // given I have a fruit giving the healthy food status for 4 cycle
        $consumableDiseaseConfig = $this->consumableDiseaseService->findConsumableDiseases(GameFruitEnum::KUBINUS, $this->daedalus);
        $consumableDiseaseConfig->setHealthyDuration(2);

        $fluHealerFruit = $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: GameFruitEnum::KUBINUS,
            equipmentHolder: $this->player,
            reasons: [],
            time: new \DateTime(),
        );

        // when I call handleConsumable on the player
        $this->diseaseCauseService->handleConsumable($this->player, $fluHealerFruit);

        // then the player has the healthy food status for 2 cycle
        $I->assertTrue($this->player->hasStatus(PlayerStatusEnum::HEALTHY_FOOD));
        $I->assertEquals(2, $this->player->getChargeStatusByName(PlayerStatusEnum::HEALTHY_FOOD)->getCharge());

        // when I call handleConsumable on the player a second time
        $this->diseaseCauseService->handleConsumable($this->player, $fluHealerFruit);
        // then I can see that the duration of the status was extended
        $I->assertEquals(4, $this->player->getChargeStatusByName(PlayerStatusEnum::HEALTHY_FOOD)->getCharge());
    }
}
