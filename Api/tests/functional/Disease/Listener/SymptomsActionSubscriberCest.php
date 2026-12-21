<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Disease\Listener;

use Mush\Action\Actions\Consume;
use Mush\Action\Actions\Infect;
use Mush\Action\Actions\Move;
use Mush\Action\Actions\Repair;
use Mush\Action\Actions\Take;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Enum\ActionEnum;
use Mush\Disease\Entity\PlayerDisease;
use Mush\Disease\Enum\DiseaseEnum;
use Mush\Disease\Enum\DisorderEnum;
use Mush\Disease\Enum\InjuryEnum;
use Mush\Disease\Enum\SymptomEnum;
use Mush\Disease\Service\PlayerDiseaseServiceInterface;
use Mush\Equipment\Entity\Config\EquipmentConfig;
use Mush\Equipment\Entity\Door;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\GameRationEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Enum\WeaponEventEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Modifier\Entity\Config\ModifierActivationRequirement;
use Mush\Modifier\Enum\ModifierRequirementEnum;
use Mush\Place\Enum\RoomEnum;
use Mush\RoomLog\Entity\RoomLog;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class SymptomsActionSubscriberCest extends AbstractFunctionalTest
{
    private PlayerDiseaseServiceInterface $playerDiseaseService;

    private Move $move;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->playerDiseaseService = $I->grabService(PlayerDiseaseServiceInterface::class);
        $this->move = $I->grabService(Move::class);

        $medlab = $this->createExtraPlace(RoomEnum::MEDLAB, $I, $this->daedalus);
        $door = Door::createFromRooms($this->player->getPlace(), $medlab);
        $door->setEquipment($I->grabEntityFromRepository(EquipmentConfig::class, ['name' => 'door_default']));
        $I->haveInRepository($door);

        $this->move->loadParameters(
            actionConfig: $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::MOVE]),
            actionProvider: $door,
            player: $this->player,
            target: $door,
        );
    }

    public function testBreakoutsSymptom(FunctionalTester $I): void
    {
        $this->givenPlayerHasDisease(DiseaseEnum::SKIN_INFLAMMATION->toString());

        // given breakouts_on_move does not have random_16 requirement
        $this->player->getModifiers()
            ->getByModifierNameOrThrow(SymptomEnum::BREAKOUTS)->getEventModifierConfigOrThrow()
            ->setModifierActivationRequirements([]);

        // when player moves
        $this->move->execute();

        $this->thenISeeTheFollowingLogInPlayerRoom(SymptomEnum::BREAKOUTS, $I);
    }

    public function testCatAllergySymptom(FunctionalTester $I): void
    {
        $this->player->setHealthPoint(10);

        $this->givenPlayerHasDisease(DiseaseEnum::CAT_ALLERGY->toString());

        $schrodinger = $this->createEquipment(ItemEnum::SCHRODINGER, $this->player->getPlace());

        $takeCat = $I->grabService(Take::class);

        $takeCat->loadParameters(
            actionConfig: $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::TAKE_CAT])->setInjuryRate(0),
            actionProvider: $schrodinger,
            player: $this->player,
            target: $schrodinger,
        );

        $takeCat->execute();

        // Max HP is lost before damage is dealt, so we need to account for burning hand max hp penalty and remove one hp more
        $I->assertEquals(3, $this->player->getHealthPoint());

        $I->assertTrue($this->player->hasMedicalConditionByName(DiseaseEnum::QUINCKS_OEDEMA->toString()));

        $I->assertTrue($this->player->hasAnyMedicalConditionByName([InjuryEnum::BURNT_ARMS->toString(), InjuryEnum::BURNT_HAND->toString()]));

        $this->thenISeeTheFollowingLogInPlayerRoom(SymptomEnum::CAT_ALLERGY, $I);
    }

    public function testDroolingSymptom(FunctionalTester $I): void
    {
        $this->givenPlayerHasDisease(DiseaseEnum::SPACE_RABIES->toString());

        // given drooling_on_move does not have random_16 requirement
        $this->player->getModifiers()
            ->getByModifierNameOrThrow(SymptomEnum::DROOLING)->getEventModifierConfigOrThrow()
            ->setModifierActivationRequirements([]);

        // when player moves
        $this->move->execute();

        $this->thenISeeTheFollowingLogInPlayerRoom(SymptomEnum::DROOLING, $I);
    }

    public function testFoamingMouthSymptom(FunctionalTester $I): void
    {
        $this->givenPlayerHasDisease(DiseaseEnum::SPACE_RABIES->toString());

        // given foaming_on_move does not have random_16 requirement
        $this->player->getModifiers()
            ->getByModifierNameOrThrow(SymptomEnum::FOAMING_MOUTH)->getEventModifierConfigOrThrow()
            ->setModifierActivationRequirements([]);

        // when player moves
        $this->move->execute();

        $this->thenISeeTheFollowingLogInPlayerRoom(SymptomEnum::FOAMING_MOUTH, $I);
    }

    public function testCatSneezingSymptom(FunctionalTester $I): void
    {
        $this->givenPlayerHasDisease(DiseaseEnum::CAT_ALLERGY->toString());

        // given cat_sneezing_on_move does not have random_16 requirement
        $this->player->getModifiers()
            ->getByModifierNameOrThrow(SymptomEnum::SNEEZING)->getEventModifierConfigOrThrow()
            ->setModifierActivationRequirements([
                $I->grabEntityFromRepository(ModifierActivationRequirement::class, ['name' => 'item_in_room_schrodinger']),
            ]);

        $this->createEquipment(ItemEnum::SCHRODINGER, $this->daedalus->getPlaceByName(RoomEnum::MEDLAB));

        $this->move->execute();

        $this->thenISeeTheFollowingLogInPlayerRoom(SymptomEnum::SNEEZING, $I);
    }

    public function testVomitingOnConsumeSymptom(FunctionalTester $I): void
    {
        $this->givenPlayerHasDisease(DiseaseEnum::ACID_REFLUX->toString());

        $consume = $I->grabService(Consume::class);

        $ration = $this->createEquipment(GameRationEnum::COOKED_RATION, $this->player->getPlace());

        $consume->loadParameters(
            actionConfig: $I->grabEntityFromRepository(ActionConfig::class, ['name' => ActionEnum::CONSUME]),
            actionProvider: $ration,
            player: $this->player,
            target: $ration,
        );

        $consume->execute();

        $this->thenISeeTheFollowingLogInPlayerRoom(SymptomEnum::VOMITING, $I);

        $I->assertTrue($this->player->hasStatus(PlayerStatusEnum::DIRTY));
        // kuan ti should also be dirty as he is in the same room
        $I->assertTrue($this->kuanTi->hasStatus(PlayerStatusEnum::DIRTY));
    }

    public function testVomitingOnMoveSymptom(FunctionalTester $I): void
    {
        $this->givenPlayerHasDisease(DiseaseEnum::SLIGHT_NAUSEA->toString());

        $this->move->execute();

        $this->thenISeeTheFollowingLogInPlayerRoom(SymptomEnum::VOMITING, $I);
    }

    public function testFearOfCatsSymptom(FunctionalTester $I): void
    {
        $this->givenPlayerHasDisease(DisorderEnum::AILUROPHOBIA->toString());

        // given fear_of_cat_on_move does not have random_50 requirement
        $this->player->getModifiers()
            ->getByModifierNameOrThrow(SymptomEnum::FEAR_OF_CATS)->getEventModifierConfigOrThrow()
            ->setModifierActivationRequirements([
                $I->grabEntityFromRepository(ModifierActivationRequirement::class, ['name' => 'item_in_room_schrodinger']),
            ]);

        $this->createEquipment(ItemEnum::SCHRODINGER, $this->daedalus->getPlaceByName(RoomEnum::MEDLAB));

        $this->move->execute();

        $this->thenISeeTheFollowingLogInMedlab(SymptomEnum::FEAR_OF_CATS, $I);

        $this->thenPlayerIsBackInLab($I);
    }

    public function testPsychoticAttackSymptomNeedsTarget(FunctionalTester $I): void
    {
        $this->givenPlayerHasDisease(DisorderEnum::PSYCHOTIC_EPISODE->toString());
        // given a blaster in hand
        $this->createEquipment(ItemEnum::BLASTER, $this->player);

        // given psychotic_attacks_on_move does not have random_16 requirement
        $notAloneRequirement = $I->grabEntityFromRepository(ModifierActivationRequirement::class, ['name' => 'player_in_room_not_alone']);
        $hasWeaponRequirement = $I->grabEntityFromRepository(ModifierActivationRequirement::class, ['name' => ModifierRequirementEnum::PLAYER_ANY_WEAPON]);
        $this->player->getModifiers()
            ->getByModifierNameOrThrow(SymptomEnum::PSYCHOTIC_ATTACKS)->getEventModifierConfigOrThrow()
            ->setModifierActivationRequirements(
                [$notAloneRequirement, $hasWeaponRequirement]
            );

        $this->move->execute();
        $this->thenNothingHappens(SymptomEnum::PSYCHOTIC_ATTACKS, $I);
    }

    public function testPsychoticAttackSymptomNeedsWeapon(FunctionalTester $I): void
    {
        $this->givenPlayerHasDisease(DisorderEnum::PSYCHOTIC_EPISODE->toString());
        // given a target in room
        $this->player2->setPlace($this->daedalus->getPlaceByName(RoomEnum::MEDLAB));

        // given psychotic_attacks_on_move does not have random_16 requirement
        $notAloneRequirement = $I->grabEntityFromRepository(ModifierActivationRequirement::class, ['name' => 'player_in_room_not_alone']);
        $hasWeaponRequirement = $I->grabEntityFromRepository(ModifierActivationRequirement::class, ['name' => ModifierRequirementEnum::PLAYER_ANY_WEAPON]);
        $this->player->getModifiers()
            ->getByModifierNameOrThrow(SymptomEnum::PSYCHOTIC_ATTACKS)->getEventModifierConfigOrThrow()
            ->setModifierActivationRequirements(
                [$notAloneRequirement, $hasWeaponRequirement]
            );

        $this->move->execute();
        $this->thenNothingHappens(SymptomEnum::PSYCHOTIC_ATTACKS, $I);
    }

    public function testPsychoticAttackSymptom(FunctionalTester $I): void
    {
        $this->givenPlayerHasDisease(DisorderEnum::PSYCHOTIC_EPISODE->toString());
        // given a blaster
        $blaster = $this->createEquipment(ItemEnum::BLASTER, $this->player);
        // given a target in room
        $this->player2->setPlace($this->daedalus->getPlaceByName(RoomEnum::MEDLAB));

        // given blaster always misses
        $blaster->getWeaponMechanicOrThrow()
            ->setBaseAccuracy(0)
            ->setFailedEventKeys(
                [WeaponEventEnum::BLASTER_FAILED_SHOT->toString() => 1]
            );

        // given psychotic_attacks_on_move does not have random_16 requirement
        $notAloneRequirement = $I->grabEntityFromRepository(ModifierActivationRequirement::class, ['name' => 'player_in_room_not_alone']);
        $hasWeaponRequirement = $I->grabEntityFromRepository(ModifierActivationRequirement::class, ['name' => ModifierRequirementEnum::PLAYER_ANY_WEAPON]);
        $this->player->getModifiers()
            ->getByModifierNameOrThrow(SymptomEnum::PSYCHOTIC_ATTACKS)->getEventModifierConfigOrThrow()
            ->setModifierActivationRequirements(
                [$notAloneRequirement, $hasWeaponRequirement]
            );

        $this->move->execute();

        $this->thenModeratorsSeeTheFollowingLogInPlayerRoom(SymptomEnum::PSYCHOTIC_ATTACKS, $I);
        $this->thenPlayerHasShotAtPlayer2($I);
    }

    public function lowEnergySymptomShouldLeaveLogWhenActionIsFailed(FunctionalTester $I): void
    {
        // given Chun has vitamin deficiency
        $this->playerDiseaseService->createDiseaseFromName(DiseaseEnum::VITAMIN_DEFICIENCY->toString(), $this->chun);
        // given there is a broken fuel tank to repair
        $fuelTank = $this->createEquipment(EquipmentEnum::FUEL_TANK, $this->chun->getPlace());
        $this->createStatusOn(EquipmentStatusEnum::BROKEN, $fuelTank);

        // when Chun repair with 0% success
        $repair = $I->grabService(Repair::class);
        $repair->loadParameters(
            actionConfig: $I->grabEntityFromRepository(ActionConfig::class, ['name' => 'repair_percent_1'])->setSuccessRate(0),
            actionProvider: $fuelTank,
            player: $this->chun,
            target: $fuelTank,
        );

        $repair->execute();

        // we should see a low energy log
        $I->seeInRepository(RoomLog::class, [
            'log' => SymptomEnum::LOW_ENERGY,
            'visibility' => 'public',
        ]);
    }

    public function mushAllergyDeadlyShouldKillPlayerOnReceivingSpore(FunctionalTester $I): void
    {
        // given Kuan Ti has mush allergy
        $this->playerDiseaseService->createDiseaseFromName(DiseaseEnum::MUSH_ALLERGY->toString(), $this->kuanTi);

        // given chun is mush with spores
        $this->convertPlayerToMush($I, $this->chun);
        $this->chun->setSpores(1);

        // when Chun infect kuan ti
        $infect = $I->grabService(Infect::class);
        $infect->loadParameters(
            actionConfig: $I->grabEntityFromRepository(ActionConfig::class, ['name' => 'infect']),
            actionProvider: $this->kuanTi,
            player: $this->chun,
            target: $this->kuanTi,
        );

        $infect->execute();

        // we should see a spore allergy log
        $I->seeInRepository(RoomLog::class, [
            'log' => SymptomEnum::SPORE_ALLERGY_DEADLY,
            'visibility' => 'public',
        ]);

        // kuan ti should be dead
        $I->assertTrue($this->kuanTi->isDead());
    }

    public function mushAllergyDeadlyShouldKillPlayerOnReceivingSporeEvenIfConverted(FunctionalTester $I): void
    {
        // given Kuan Ti has mush allergy
        $this->playerDiseaseService->createDiseaseFromName(DiseaseEnum::MUSH_ALLERGY->toString(), $this->kuanTi);

        // given chun is mush with spores
        $this->convertPlayerToMush($I, $this->chun);
        $this->chun->setSpores(1);

        // given kuan ti is ready to be converted
        $this->kuanTi->setSpores(2);

        // when Chun infect kuan ti
        $infect = $I->grabService(Infect::class);
        $infect->loadParameters(
            actionConfig: $I->grabEntityFromRepository(ActionConfig::class, ['name' => 'infect']),
            actionProvider: $this->kuanTi,
            player: $this->chun,
            target: $this->kuanTi,
        );

        $infect->execute();

        // we should see a spore allergy log
        $I->seeInRepository(RoomLog::class, [
            'log' => SymptomEnum::SPORE_ALLERGY_DEADLY,
            'visibility' => 'public',
        ]);

        // kuan ti should be dead
        $I->assertTrue($this->kuanTi->isDead());
    }

    public function mushAllergyNOTDeadlyShouldGivePlayerOedemaOnReceivingSpore(FunctionalTester $I): void
    {
        // given Kuan Ti has mush allergy
        $this->playerDiseaseService->createDiseaseFromName(DiseaseEnum::BLACK_BITE->toString(), $this->kuanTi);

        // given chun is mush with spores
        $this->convertPlayerToMush($I, $this->chun);
        $this->chun->setSpores(1);

        // when Chun infect kuan ti
        $infect = $I->grabService(Infect::class);
        $infect->loadParameters(
            actionConfig: $I->grabEntityFromRepository(ActionConfig::class, ['name' => 'infect']),
            actionProvider: $this->kuanTi,
            player: $this->chun,
            target: $this->kuanTi,
        );

        $infect->execute();

        // kuan ti should have oedema
        $I->assertTrue($this->kuanTi->hasMedicalConditionByName(DiseaseEnum::QUINCKS_OEDEMA->toString()));
    }

    // biting happens on cycle change, not on action -- no test needed here (go see Api/tests/functional/Disease/Event/PlayerEventCest.php)

    private function givenPlayerHasDisease(string $diseaseName): PlayerDisease
    {
        return $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: $diseaseName,
            player: $this->player,
            reasons: [],
        );
    }

    private function thenISeeTheFollowingLogInPlayerRoom(string $logKey, FunctionalTester $I): void
    {
        $I->seeInRepository(
            RoomLog::class,
            [
                'place' => $this->player->getPlace()->getLogName(),
                'log' => $logKey,
                'visibility' => VisibilityEnum::PUBLIC,
            ]
        );
    }

    private function thenModeratorsSeeTheFollowingLogInPlayerRoom(string $logKey, FunctionalTester $I): void
    {
        $I->seeInRepository(
            RoomLog::class,
            [
                'place' => $this->player->getPlace()->getLogName(),
                'playerInfo' => $this->player->getPlayerInfo()->getId(),
                'log' => $logKey,
                'visibility' => VisibilityEnum::HIDDEN,
            ]
        );
    }

    private function thenNothingHappens(string $logKey, FunctionalTester $I): void
    {
        $I->dontSeeInRepository(
            RoomLog::class,
            [
                'place' => $this->player->getPlace()->getLogName(),
                'playerInfo' => $this->player->getPlayerInfo()->getId(),
                'log' => $logKey,
                'visibility' => VisibilityEnum::HIDDEN,
            ]
        );
    }

    private function thenISeeTheFollowingLogInMedlab(string $logKey, FunctionalTester $I): void
    {
        $I->seeInRepository(
            RoomLog::class,
            [
                'place' => RoomEnum::MEDLAB,
                'playerInfo' => $this->player->getPlayerInfo()->getId(),
                'log' => $logKey,
                'visibility' => VisibilityEnum::PUBLIC,
            ]
        );
    }

    private function thenPlayerIsBackInLab(FunctionalTester $I): void
    {
        $I->assertTrue($this->player->getPlace()->getName() === RoomEnum::LABORATORY);
    }

    private function thenPlayerHasShotAtPlayer2(FunctionalTester $I): void
    {
        $I->seeInRepository(
            RoomLog::class,
            [
                'place' => $this->player->getPlace()->getLogName(),
                'playerInfo' => $this->player->getPlayerInfo()->getId(),
                'log' => WeaponEventEnum::BLASTER_FAILED_SHOT->toString(),
                'visibility' => VisibilityEnum::PUBLIC,
            ]
        );
    }
}
