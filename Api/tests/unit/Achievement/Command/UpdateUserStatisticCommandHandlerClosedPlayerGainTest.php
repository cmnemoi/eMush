<?php

declare(strict_types=1);

namespace Mush\Tests\Unit\Achievement\Command;

use Mush\Achievement\Command\UpdateUserStatisticCommand;
use Mush\Achievement\Command\UpdateUserStatisticCommandHandler;
use Mush\Achievement\ConfigData\StatisticConfigData;
use Mush\Achievement\Entity\Statistic;
use Mush\Achievement\Entity\StatisticConfig;
use Mush\Achievement\Enum\StatisticEnum;
use Mush\Game\Enum\LanguageEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Player\Entity\ClosedPlayer;
use Mush\Player\Repository\ClosedPlayerRepositoryInterface;
use Mush\Tests\unit\Achievement\TestDoubles\InMemoryStatisticConfigRepository;
use Mush\Tests\unit\Achievement\TestDoubles\InMemoryStatisticRepository;
use Mush\User\Factory\UserFactory;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class UpdateUserStatisticCommandHandlerClosedPlayerGainTest extends TestCase
{
    private InMemoryStatisticRepository $statisticRepository;
    private ClosedPlayerRepositoryInterface $closedPlayerRepository;
    private ClosedPlayer $closedPlayer;
    private UpdateUserStatisticCommandHandler $handler;
    private int $userId;
    private int $closedDaedalusId = 42;

    protected function setUp(): void
    {
        $this->statisticRepository = new InMemoryStatisticRepository();
        $this->closedPlayer = $this->createMock(ClosedPlayer::class);
        $this->closedPlayerRepository = $this->createMock(ClosedPlayerRepositoryInterface::class);
        $this->closedPlayerRepository->method('findOneByUserIdAndClosedDaedalusId')->willReturn($this->closedPlayer);

        $this->handler = new UpdateUserStatisticCommandHandler(
            closedPlayerRepository: $this->closedPlayerRepository,
            eventService: self::createStub(EventServiceInterface::class),
            statisticConfigRepository: new InMemoryStatisticConfigRepository(),
            statisticRepository: $this->statisticRepository
        );
        $this->userId = UserFactory::createUser()->getId();
    }

    public function testMaxStrategyGainIsNotRecordedOnClosedPlayerWhenNotANewRecord(): void
    {
        $this->givenUserHasExistingStatisticWithCount(StatisticEnum::DAY_MAX, 5);

        $this->closedPlayer->expects(self::never())->method('recordStatisticGain');

        $this->whenUpdatingStatistic(StatisticEnum::DAY_MAX, 3);
    }

    public function testMaxStrategyGainIsNotRecordedOnClosedPlayerWhenEqualToTheRecord(): void
    {
        $this->givenUserHasExistingStatisticWithCount(StatisticEnum::DAY_MAX, 5);

        $this->closedPlayer->expects(self::never())->method('recordStatisticGain');

        $this->whenUpdatingStatistic(StatisticEnum::DAY_MAX, 5);
    }

    public function testMaxStrategyGainIsRecordedOnClosedPlayerWhenItBeatsTheRecord(): void
    {
        $this->givenUserHasExistingStatisticWithCount(StatisticEnum::DAY_MAX, 5);

        $this->closedPlayer->expects(self::once())->method('recordStatisticGain')->with(StatisticEnum::DAY_MAX, 9, 5);

        $this->whenUpdatingStatistic(StatisticEnum::DAY_MAX, 9);
    }

    public function testMaxStrategyGainIsRecordedOnClosedPlayerWhenThereIsNoExistingRecord(): void
    {
        $this->closedPlayer->expects(self::once())->method('recordStatisticGain')->with(StatisticEnum::DAY_MAX, 3, 0);

        $this->whenUpdatingStatistic(StatisticEnum::DAY_MAX, 3);
    }

    public function testIncrementStrategyGainIsAlwaysRecordedOnClosedPlayer(): void
    {
        $this->givenUserHasExistingStatisticWithCount(StatisticEnum::PLANET_SCANNED, 5);

        $this->closedPlayer->expects(self::once())->method('recordStatisticGain')->with(StatisticEnum::PLANET_SCANNED, 1, 5);

        $this->whenUpdatingStatistic(StatisticEnum::PLANET_SCANNED, 1);
    }

    public function testIncrementStrategyGainReportsZeroExistingWhenThereIsNoPriorStatistic(): void
    {
        $this->closedPlayer->expects(self::once())->method('recordStatisticGain')->with(StatisticEnum::PLANET_SCANNED, 1, 0);

        $this->whenUpdatingStatistic(StatisticEnum::PLANET_SCANNED, 1);
    }

    private function givenUserHasExistingStatisticWithCount(StatisticEnum $statisticName, int $count): void
    {
        $existingStatistic = new Statistic(
            StatisticConfig::fromDto(StatisticConfigData::getByName($statisticName)),
            $this->userId,
            $count
        );
        $this->statisticRepository->save($existingStatistic);
    }

    private function whenUpdatingStatistic(StatisticEnum $statisticName, int $count): void
    {
        ($this->handler)(new UpdateUserStatisticCommand(
            $this->userId,
            $statisticName,
            LanguageEnum::FRENCH,
            $count,
            closedDaedalusId: $this->closedDaedalusId,
        ));
    }
}
