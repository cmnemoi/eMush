<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Communications\Service;

use Doctrine\ORM\EntityManagerInterface;
use Mush\Communications\Entity\TradeAsset;
use Mush\Communications\Entity\TradeOption;
use Mush\Communications\Enum\TradeAssetEnum;
use Mush\Communications\Event\TradeAssetsCreatedEvent;
use Mush\Communications\Repository\TradeOptionRepositoryInterface;
use Mush\Communications\Service\CreateOfferedTradeAssetsService;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Enum\DaedalusVariableEnum;
use Mush\Daedalus\Factory\DaedalusFactory;
use Mush\Daedalus\Repository\DaedalusRepositoryInterface;
use Mush\Daedalus\Repository\InMemoryDaedalusRepository;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Service\EquipmentEffectServiceInterface;
use Mush\Game\Service\CycleServiceInterface;
use Mush\Game\Service\EventServiceInterface;
use Mush\Player\Entity\Player;
use Mush\Player\Factory\PlayerFactory;
use Mush\Project\Entity\Project;
use Mush\Project\Enum\ProjectName;
use Mush\Project\Factory\ProjectFactory;
use Mush\RoomLog\Enum\LogEnum;
use Mush\RoomLog\Repository\InMemoryRoomLogRepository;
use Mush\RoomLog\Repository\RoomLogRepositoryInterface;
use Mush\Tests\unit\Communications\TestDoubles\Repository\InMemoryTradeOptionRepository;
use Mush\Tests\unit\Communications\TestDoubles\Service\FakeEventService;
use Mush\Tests\unit\TestDoubles\TestServices;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class CreateOfferedTradeAssetsServiceTest extends TestCase
{
    private CreateOfferedTradeAssetsService $createOfferedTradeAssets;

    private FakeEventService $eventService;
    private InMemoryDaedalusRepository $daedalusRepository;
    private InMemoryTradeOptionRepository $tradeOptionRepository;
    private InMemoryRoomLogRepository $roomLogRepository;

    protected function setUp(): void
    {
        $services = (new TestServices())
            ->provide(CycleServiceInterface::class, self::createStub(CycleServiceInterface::class))
            ->provide(EntityManagerInterface::class, self::createStub(EntityManagerInterface::class))
            ->provide(EquipmentEffectServiceInterface::class, self::createStub(EquipmentEffectServiceInterface::class));

        $this->eventService = $services->get(EventServiceInterface::class);
        $this->daedalusRepository = $services->get(DaedalusRepositoryInterface::class);
        $this->tradeOptionRepository = $services->get(TradeOptionRepositoryInterface::class);
        $this->roomLogRepository = $services->get(RoomLogRepositoryInterface::class);
        $this->createOfferedTradeAssets = $services->get(CreateOfferedTradeAssetsService::class);
    }

    public function testShouldCreateOfferedTradeItemAssetsInPlayerRoom(): void
    {
        $player = $this->givenPlayerInDaedalus();
        $tradeOption = $this->givenTradeOptionOfferingItems(ItemEnum::HYDROPOT, 2);

        $this->whenICreateOfferedTradeAssets($player, $tradeOption);

        $this->thenPlayerRoomShouldHaveItems($player, ItemEnum::HYDROPOT, 2);
    }

    public function testShouldFinishRandomNeronProjects(): void
    {
        $player = $this->givenPlayerInDaedalus();
        $tradeOption = $this->givenTradeOptionOfferingRandomProjects(quantity: 2);
        $this->givenDaedalusHasUnfinishedProjects($player->getDaedalus(), 3);

        $this->whenICreateOfferedTradeAssets($player, $tradeOption);

        $this->thenDaedalusShouldHaveFinishedProjects($player->getDaedalus(), 2);
    }

    public function testShouldFinishSpecificNeronProject(): void
    {
        $player = $this->givenPlayerInDaedalus();
        $tradeOption = $this->givenTradeOptionOfferingSpecificProject(ProjectName::PILGRED);
        $pilgredProject = $this->givenDaedalusHasPilgredProject($player->getDaedalus());

        $this->whenICreateOfferedTradeAssets($player, $tradeOption);

        $this->thenProjectShouldBeFinished($pilgredProject);
    }

    public function testShouldCreateOxygenCapsulesInPlayerRoom(): void
    {
        $player = $this->givenPlayerInDaedalus();
        $tradeOption = $this->givenTradeOptionOfferingDaedalusVariable(DaedalusVariableEnum::OXYGEN, 10);

        $this->whenICreateOfferedTradeAssets($player, $tradeOption);

        $this->thenPlayerRoomShouldHaveItems($player, ItemEnum::OXYGEN_CAPSULE, 10);
    }

    public function testShouldCreateFuelCapsulesInPlayerRoom(): void
    {
        $player = $this->givenPlayerInDaedalus();
        $tradeOption = $this->givenTradeOptionOfferingDaedalusVariable(DaedalusVariableEnum::FUEL, 10);

        $this->whenICreateOfferedTradeAssets($player, $tradeOption);

        $this->thenPlayerRoomShouldHaveItems($player, ItemEnum::FUEL_CAPSULE, 10);
    }

    public function testShouldCreateRoomLogForCreatedItems(): void
    {
        $player = $this->givenPlayerInDaedalus();
        $tradeOption = $this->givenTradeOptionOfferingItems(ItemEnum::HYDROPOT, 2);

        $this->whenICreateOfferedTradeAssets($player, $tradeOption);

        $this->thenRoomLogShouldBeCreated(LogEnum::TRADE_ASSETS_CREATED);
    }

    public function testShouldCreateRoomLogForCreatedDaedalusVariableItems(): void
    {
        $player = $this->givenPlayerInDaedalus();
        $tradeOption = $this->givenTradeOptionOfferingDaedalusVariable(DaedalusVariableEnum::OXYGEN, 10);

        $this->whenICreateOfferedTradeAssets($player, $tradeOption);

        $this->thenRoomLogShouldBeCreated(LogEnum::TRADE_ASSETS_CREATED);
    }

    public function testShouldCreateTradeAssetsCreatedEvent(): void
    {
        $player = $this->givenPlayerInDaedalus();
        $tradeOption = $this->givenTradeOptionOfferingItems(ItemEnum::HYDROPOT, 2);

        $this->whenICreateOfferedTradeAssets($player, $tradeOption);

        self::assertSame(1, $this->eventService->numberOfCallsTo(TradeAssetsCreatedEvent::class));
    }

    private function givenPlayerInDaedalus(): Player
    {
        $daedalus = DaedalusFactory::createDaedalus();
        $this->daedalusRepository->save($daedalus);

        return PlayerFactory::createPlayerWithDaedalus($daedalus);
    }

    private function givenTradeOptionOfferingItems(string $itemName, int $quantity): TradeOption
    {
        $tradeOption = new TradeOption(
            requiredAssets: [],
            offeredAssets: [
                new TradeAsset(
                    type: TradeAssetEnum::ITEM,
                    quantity: $quantity,
                    assetName: $itemName,
                ),
            ],
        );
        $this->tradeOptionRepository->save($tradeOption);

        return $tradeOption;
    }

    private function givenTradeOptionOfferingRandomProjects(int $quantity): TradeOption
    {
        $tradeOption = new TradeOption(
            requiredAssets: [],
            offeredAssets: [new TradeAsset(type: TradeAssetEnum::RANDOM_PROJECT, quantity: $quantity)],
        );
        $this->tradeOptionRepository->save($tradeOption);

        return $tradeOption;
    }

    private function givenTradeOptionOfferingSpecificProject(ProjectName $projectName): TradeOption
    {
        $tradeOption = new TradeOption(
            requiredAssets: [],
            offeredAssets: [new TradeAsset(type: TradeAssetEnum::SPECIFIC_PROJECT, quantity: 1, assetName: $projectName->toString())],
        );
        $this->tradeOptionRepository->save($tradeOption);

        return $tradeOption;
    }

    private function givenTradeOptionOfferingDaedalusVariable(string $variable, int $quantity): TradeOption
    {
        $tradeOption = new TradeOption(
            requiredAssets: [],
            offeredAssets: [new TradeAsset(type: TradeAssetEnum::DAEDALUS_VARIABLE, quantity: $quantity, assetName: $variable)],
        );
        $this->tradeOptionRepository->save($tradeOption);

        return $tradeOption;
    }

    private function givenDaedalusHasUnfinishedProjects(Daedalus $daedalus, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            ProjectFactory::createDummyNeronProjectForDaedalus($daedalus);
        }
    }

    private function givenDaedalusHasPilgredProject(Daedalus $daedalus): Project
    {
        return ProjectFactory::createPilgredProjectForDaedalus($daedalus);
    }

    private function whenICreateOfferedTradeAssets(Player $player, TradeOption $tradeOption): void
    {
        $this->createOfferedTradeAssets->execute($player, $tradeOption->getId());
    }

    private function thenPlayerRoomShouldHaveItems(Player $player, string $itemName, int $expectedCount): void
    {
        self::assertCount(
            $expectedCount,
            $player->getPlace()->getEquipmentsByNames([$itemName]),
            \sprintf('Player room should have %d %s', $expectedCount, $itemName)
        );
    }

    private function thenDaedalusShouldHaveFinishedProjects(Daedalus $daedalus, int $expectedCount): void
    {
        self::assertCount(
            $expectedCount,
            $daedalus->getFinishedNeronProjects(),
            \sprintf('Daedalus should have %d finished projects', $expectedCount)
        );
    }

    private function thenProjectShouldBeFinished(Project $project): void
    {
        self::assertTrue(
            $project->isFinished(),
            \sprintf('%s project should be finished', $project->getName())
        );
    }

    private function thenRoomLogShouldBeCreated(string $logKey): void
    {
        self::assertNotNull(
            $this->roomLogRepository->findOneByLogKey($logKey),
            \sprintf('Room log should be created for %s', $logKey)
        );
    }
}
