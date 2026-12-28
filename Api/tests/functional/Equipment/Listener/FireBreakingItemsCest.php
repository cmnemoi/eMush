<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Equipment\Listener;

use Mush\Daedalus\Event\DaedalusCycleEvent;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Enum\GearItemEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Game\Enum\EventEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\EventService;
use Mush\Game\Service\EventServiceInterface;
use Mush\Place\Collection\PlaceCollection;
use Mush\Place\Enum\RoomEnum;
use Mush\RoomLog\Entity\RoomLog;
use Mush\RoomLog\Enum\LogEnum;
use Mush\RoomLog\Enum\StatusEventLogEnum;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Status\Enum\StatusEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class FireBreakingItemsCest extends AbstractFunctionalTest
{
    private EventServiceInterface $eventService;
    private GameEquipmentServiceInterface $gameEquipmentService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->eventService = $I->grabService(EventService::class);
        $this->gameEquipmentService = $I->grabService(GameEquipmentServiceInterface::class);

        $this->givenFireGuaranteesEquipmentDamage();
        $this->givenFireInRoom();
    }

    public function shouldFireBreakBreakableItem(FunctionalTester $I): void
    {
        $talkie = $this->givenRoomHasAnItem(ItemEnum::BLASTER);
        $this->whenCyclePasses();
        $this->thenThisItemShouldBeBroken($talkie, $I);
        $this->thenBrokenItemLogIsPrinted($I);
        $this->thenItemDestroyedLogIsNotPrinted($I);
    }

    public function shouldFireBurnItems(FunctionalTester $I): void
    {
        $postIt = $this->givenRoomHasAnItem(ItemEnum::POST_IT);
        $this->whenCyclePasses();
        $I->assertTrue($postIt->hasStatus(EquipmentStatusEnum::SMOULDERING));
        $this->thenBrokenItemLogIsNotPrinted($I);
        $this->thenItemDestroyedLogIsNotPrinted($I);
    }

    public function testShellExplodeWhenDestroyedByFire(FunctionalTester $I): void
    {
        $this->givenRoomHasAnItem(GearItemEnum::INVERTEBRATE_SHELL);
        $this->givenRoomHasAnItem(GearItemEnum::INVERTEBRATE_SHELL);
        $this->givenRoomHasAnItem(GearItemEnum::INVERTEBRATE_SHELL);
        $this->thenRoomShouldHaveEquipmentOfTheFollowingAmount(3, $I);

        $this->whenCyclePasses();
        $this->thenRoomShouldHaveEquipmentOfTheFollowingAmount(3, $I);
        $this->thenShellExplosionIsNotPrinted($I);

        $this->whenCyclePasses();
        $this->thenRoomShouldHaveEquipmentOfTheFollowingAmount(0, $I);
        $this->thenBrokenItemLogIsNotPrinted($I);
        $this->thenShellExplosionIsPrinted($I);
    }

    public function testFuelExplodeWhenDestroyedByFire(FunctionalTester $I): void
    {
        // given fire can't propagate naturally
        $this->daedalus->getGameConfig()->getDifficultyConfig()->setPropagatingFireRate(0);

        $this->givenRoomHasAnItem(ItemEnum::FUEL_CAPSULE);
        $this->givenRoomHasAnItem(ItemEnum::FUEL_CAPSULE);
        $this->givenRoomHasAnItem(ItemEnum::FUEL_CAPSULE);
        $this->thenRoomShouldHaveEquipmentOfTheFollowingAmount(3, $I);

        // given we have many rooms adjacent to the main one
        $lab = $this->chun->getPlace();
        $corridor = $this->createExtraPlace(RoomEnum::FRONT_CORRIDOR, $I, $this->daedalus, $lab);
        $medlab = $this->createExtraPlace(RoomEnum::MEDLAB, $I, $this->daedalus, $lab);
        $garden = $this->createExtraPlace(RoomEnum::HYDROPONIC_GARDEN, $I, $this->daedalus, $lab);
        $dorm = $this->createExtraPlace(RoomEnum::ALPHA_DORM, $I, $this->daedalus, $lab);
        $bay = $this->createExtraPlace(RoomEnum::ICARUS_BAY, $I, $this->daedalus, $lab);

        $rooms = new PlaceCollection([$corridor, $medlab, $garden, $dorm, $bay]);

        $this->whenCyclePasses();
        $this->thenRoomShouldHaveEquipmentOfTheFollowingAmount(8, $I);
        $this->thenFuelExplosionIsNotPrinted($I);

        $this->whenCyclePasses();
        $this->thenRoomShouldHaveEquipmentOfTheFollowingAmount(5, $I);
        $this->thenOneFuelExplosionIsPrinted($I);

        // then we have 3 room outside the main one that are on fire
        $I->assertCount(3, $rooms->getAllWithStatus(StatusEnum::FIRE));
    }

    private function givenRoomHasAnItem(string $itemName): GameEquipment
    {
        return $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: $itemName,
            equipmentHolder: $this->player->getPlace(),
            reasons: [],
            time: new \DateTime()
        );
    }

    private function givenFireGuaranteesEquipmentDamage(): void
    {
        $this->daedalus->getGameConfig()->getDifficultyConfig()->setEquipmentFireBreakRate(100);
    }

    private function givenFireInRoom(): void
    {
        $fireStatus = $this->statusService->createStatusFromName(
            statusName: StatusEnum::FIRE,
            holder: $this->player->getPlace(),
            tags: [],
            time: new \DateTime()
        );
    }

    private function whenCyclePasses(): void
    {
        $this->eventService->callEvent(
            event: new DaedalusCycleEvent(
                daedalus: $this->daedalus,
                tags: [EventEnum::NEW_CYCLE],
                time: new \DateTime(),
            ),
            name: DaedalusCycleEvent::DAEDALUS_NEW_CYCLE,
        );
    }

    private function thenRoomShouldHaveEquipmentOfTheFollowingAmount(int $expectedCount, FunctionalTester $I): void
    {
        $I->assertCount($expectedCount, $this->player->getPlace()->getEquipments(), "The room should have {$expectedCount} equipment, got {$this->player->getPlace()->getEquipments()->count()}");
    }

    private function thenThisItemShouldBeBroken(GameEquipment $item, FunctionalTester $I): void
    {
        $I->assertTrue($item->hasStatus(EquipmentStatusEnum::BROKEN));
    }

    private function thenBrokenItemLogIsPrinted(FunctionalTester $I): void
    {
        $I->seeInRepository(RoomLog::class, [
            'place' => $this->player->getPlace()->getName(),
            'daedalusInfo' => $this->daedalus->getDaedalusInfo(),
            'log' => StatusEventLogEnum::EQUIPMENT_BROKEN,
            'visibility' => VisibilityEnum::PUBLIC,
        ]);
    }

    private function thenBrokenItemLogIsNotPrinted(FunctionalTester $I): void
    {
        $I->dontSeeInRepository(RoomLog::class, [
            'place' => $this->player->getPlace()->getName(),
            'daedalusInfo' => $this->daedalus->getDaedalusInfo(),
            'log' => StatusEventLogEnum::EQUIPMENT_BROKEN,
            'visibility' => VisibilityEnum::PUBLIC,
        ]);
    }

    private function thenItemDestroyedLogIsNotPrinted(FunctionalTester $I): void
    {
        $I->dontSeeInRepository(RoomLog::class, [
            'place' => $this->player->getPlace()->getName(),
            'daedalusInfo' => $this->daedalus->getDaedalusInfo(),
            'log' => LogEnum::EQUIPMENT_DESTROYED,
            'visibility' => VisibilityEnum::PUBLIC,
        ]);
    }

    private function thenShellExplosionIsPrinted(FunctionalTester $I): void
    {
        $I->seeInRepository(RoomLog::class, [
            'place' => $this->player->getPlace()->getName(),
            'daedalusInfo' => $this->daedalus->getDaedalusInfo(),
            'log' => LogEnum::INVERTEBRATE_SHELL_EXPLOSION,
            'visibility' => VisibilityEnum::PUBLIC,
        ]);
    }

    private function thenShellExplosionIsNotPrinted(FunctionalTester $I): void
    {
        $I->dontSeeInRepository(RoomLog::class, [
            'place' => $this->player->getPlace()->getName(),
            'daedalusInfo' => $this->daedalus->getDaedalusInfo(),
            'log' => LogEnum::INVERTEBRATE_SHELL_EXPLOSION,
            'visibility' => VisibilityEnum::PUBLIC,
        ]);
    }

    private function thenOneFuelExplosionIsPrinted(FunctionalTester $I): void
    {
        // will return an error if more than one log is found
        $I->grabEntityFromRepository(RoomLog::class, [
            'place' => $this->player->getPlace()->getName(),
            'daedalusInfo' => $this->daedalus->getDaedalusInfo(),
            'log' => LogEnum::FUEL_EXPLOSION,
            'visibility' => VisibilityEnum::PUBLIC,
        ]);
    }

    private function thenFuelExplosionIsNotPrinted(FunctionalTester $I): void
    {
        $I->dontSeeInRepository(RoomLog::class, [
            'place' => $this->player->getPlace()->getName(),
            'daedalusInfo' => $this->daedalus->getDaedalusInfo(),
            'log' => LogEnum::FUEL_EXPLOSION,
            'visibility' => VisibilityEnum::PUBLIC,
        ]);
    }
}
