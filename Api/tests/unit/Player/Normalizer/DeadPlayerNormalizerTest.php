<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Player\Normalizer;

use Mockery;
use Mush\Achievement\Entity\PendingStatistic;
use Mush\Achievement\Entity\Statistic;
use Mush\Achievement\Entity\StatisticConfig;
use Mush\Achievement\Enum\StatisticEnum;
use Mush\Achievement\Enum\StatisticStrategyEnum;
use Mush\Achievement\Repository\PendingStatisticRepositoryInterface;
use Mush\Achievement\Repository\StatisticRepositoryInterface;
use Mush\Achievement\ValueObject\StatisticGain;
use Mush\Daedalus\Entity\ClosedDaedalus;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Entity\DaedalusInfo;
use Mush\Game\Entity\GameConfig;
use Mush\Game\Entity\LocalizationConfig;
use Mush\Game\Enum\CharacterEnum;
use Mush\Game\Enum\GameStatusEnum;
use Mush\Game\Enum\LanguageEnum;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\Entity\Collection\PlayerCollection;
use Mush\Player\Entity\Config\CharacterConfig;
use Mush\Player\Entity\Player;
use Mush\Player\Entity\PlayerInfo;
use Mush\Player\Enum\EndCauseEnum;
use Mush\Player\Normalizer\DeadPlayerNormalizer;
use Mush\User\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @internal
 */
final class DeadPlayerNormalizerTest extends TestCase
{
    private DeadPlayerNormalizer $normalizer;

    /** @var Mockery\Mock|TranslationServiceInterface */
    private TranslationServiceInterface $translationService;

    private PendingStatisticRepositoryInterface $pendingStatisticRepository;
    private StatisticRepositoryInterface $statisticRepository;

    /**
     * @before
     */
    protected function setUp(): void
    {
        $this->translationService = \Mockery::mock(TranslationServiceInterface::class);
        $this->pendingStatisticRepository = self::createStub(PendingStatisticRepositoryInterface::class);
        $this->statisticRepository = self::createStub(StatisticRepositoryInterface::class);

        $this->normalizer = new DeadPlayerNormalizer($this->translationService, $this->pendingStatisticRepository, $this->statisticRepository);
        $this->normalizer->setNormalizer(self::createStub(NormalizerInterface::class));
    }

    /**
     * @after
     */
    protected function tearDown(): void
    {
        \Mockery::close();
    }

    public function testNormalizer(): void
    {
        $gameConfig = new GameConfig();
        $localizationConfig = new LocalizationConfig();
        $localizationConfig->setLanguage(LanguageEnum::FRENCH);

        $daedalusInfo = $this->createMock(DaedalusInfo::class);
        $daedalusInfo->method('isDaedalusFinished')->willReturn(true);

        $daedalus = $this->createMock(Daedalus::class);
        $daedalus->method('getId')->willReturn(19);
        $daedalus->method('getGameConfig')->willReturn($gameConfig);
        $daedalus->method('getCycle')->willReturn(3);
        $daedalus->method('getDay')->willReturn(56);
        $daedalus->method('getLanguage')->willReturn(LanguageEnum::FRENCH);
        $daedalus->method('getDaedalusInfo')->willReturn($daedalusInfo);

        $characterConfig = new CharacterConfig();
        $characterConfig
            ->setName(CharacterEnum::ELEESHA);

        $otherPlayerDead = $this->createMock(Player::class);
        $playerInformationDead = new PlayerInfo($otherPlayerDead, new User(), $characterConfig);
        $closedPlayerDead = $playerInformationDead->getClosedPlayer();
        $closedPlayerDead
            ->setMessage('yoyoyo')
            ->setDayCycleDeath($daedalus)
            ->setEndCause(EndCauseEnum::ALLERGY)
            ->addLike();

        $playerInformationDead->setGameStatus(GameStatusEnum::FINISHED);
        $otherPlayerDead->method('getId')->willReturn(3);
        $otherPlayerDead->method('getName')->willReturn(CharacterEnum::ELEESHA);
        $otherPlayerDead->method('getPlayerInfo')->willReturn($playerInformationDead);

        $otherPlayerAlive = $this->createMock(Player::class);
        $playerInformationAlive = new PlayerInfo($otherPlayerAlive, new User(), $characterConfig);

        $otherPlayerAlive->method('getId')->willReturn(4);
        $otherPlayerAlive->method('getName')->willReturn(CharacterEnum::ELEESHA);
        $otherPlayerAlive->method('getPlayerInfo')->willReturn($playerInformationAlive);

        $player = $this->createMock(Player::class);
        $playerInformation = new PlayerInfo($player, new User(), $characterConfig);
        $playerInformation->setGameStatus(GameStatusEnum::FINISHED);
        $closedPlayer = $playerInformation->getClosedPlayer();
        $closedPlayer
            ->setDayCycleDeath($daedalus)
            ->setEndCause(EndCauseEnum::INJURY);

        $player->method('getName')->willReturn(CharacterEnum::ELEESHA);
        $player->method('getId')->willReturn(2);
        $player->method('getTriumph')->willReturn(33);
        $player->method('getPlayerInfo')->willReturn($playerInformation);

        $this->translationService
            ->shouldReceive('translate')
            ->with('eleesha.name', [], 'characters', LanguageEnum::FRENCH)
            ->andReturn('translated eleesha')
            ->times(3);
        $this->translationService
            ->shouldReceive('translate')
            ->with('eleesha.abstract', [], 'characters', LanguageEnum::FRENCH)
            ->andReturn('translated eleesha description')
            ->times(2);
        $this->translationService
            ->shouldReceive('translate')
            ->with('allergy.name', [], 'end_cause', LanguageEnum::FRENCH)
            ->andReturn('translated end cause')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('allergy.short_name', [], 'end_cause', LanguageEnum::FRENCH)
            ->andReturn('translated end cause')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('allergy.description', [], 'end_cause', LanguageEnum::FRENCH)
            ->andReturn('translated end cause description')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('injury.name', [], 'end_cause', LanguageEnum::FRENCH)
            ->andReturn('translated injury')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('injury.short_name', [], 'end_cause', LanguageEnum::FRENCH)
            ->andReturn('translated injury')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('injury.description', [], 'end_cause', LanguageEnum::FRENCH)
            ->andReturn('translated injury description')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('still_living.name', [], 'end_cause', LanguageEnum::FRENCH)
            ->andReturn('translated still living')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('still_living.short_name', [], 'end_cause', LanguageEnum::FRENCH)
            ->andReturn('translated still living')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('still_living.description', [], 'end_cause', LanguageEnum::FRENCH)
            ->andReturn('translated still living description')
            ->times(1);

        $this->translationService
            ->shouldReceive('translate')
            ->with('calendar.description', [], 'daedalus', LanguageEnum::FRENCH)
            ->andReturn('translated calendar description')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('calendar.name', [], 'daedalus', LanguageEnum::FRENCH)
            ->andReturn('translated calendar name')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('triumph.name', [], 'player', LanguageEnum::FRENCH)
            ->andReturn('translated triumph')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('triumph.description', [], 'player', LanguageEnum::FRENCH)
            ->andReturn('translated triumph description')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('day.name', [], 'daedalus', LanguageEnum::FRENCH)
            ->andReturn('translated day')
            ->times(1);
        $this->translationService
            ->shouldReceive('translate')
            ->with('cycle.name', [], 'daedalus', LanguageEnum::FRENCH)
            ->andReturn('translated cycle')
            ->times(1);

        $daedalus->method('getPlayers')->willReturn(new PlayerCollection([$player, $otherPlayerDead, $otherPlayerAlive]));
        $player->method('getDaedalus')->willReturn($daedalus);

        $data = $this->normalizer->normalize($player, null, ['currentPlayer' => $player]);

        $expected = [
            'id' => 2,
            'character' => [
                'key' => CharacterEnum::ELEESHA,
                'value' => 'translated eleesha',
            ],
            'triumph' => [
                'name' => 'translated triumph',
                'description' => 'translated triumph description',
                'quantity' => 33,
            ],
            'daedalus' => [
                'key' => 19,
                'calendar' => [
                    'name' => 'translated calendar name',
                    'description' => 'translated calendar description',
                    'cycle' => 3,
                    'cycleName' => 'translated cycle',
                    'day' => 56,
                    'dayName' => 'translated day',
                ],
            ],
            'gameStatus' => 'finished',
            'endCause' => [
                'key' => EndCauseEnum::INJURY,
                'shortName' => 'translated injury',
                'name' => 'translated injury',
                'description' => 'translated injury description',
            ],
            'isMush' => false,
            'triumphGains' => null,
            'playerHighlights' => [],
            'statisticGains' => null,
            'players' => [
                0 => [
                    'id' => 3,
                    'character' => [
                        'key' => CharacterEnum::ELEESHA,
                        'value' => 'translated eleesha',
                        'description' => 'translated eleesha description',
                    ],
                    'deathDay' => 56,
                    'deathCycle' => 3,
                    'likes' => 1,
                    'isMush' => false,
                    'endCause' => [
                        'key' => EndCauseEnum::ALLERGY,
                        'shortName' => 'translated end cause',
                        'name' => 'translated end cause',
                        'description' => 'translated end cause description',
                    ],
                ],
                1 => [
                    'id' => 4,
                    'character' => [
                        'key' => CharacterEnum::ELEESHA,
                        'value' => 'translated eleesha',
                        'description' => 'translated eleesha description',
                    ],
                    'deathDay' => 0,
                    'deathCycle' => 0,
                    'likes' => 0,
                    'isMush' => false,
                    'endCause' => [
                        'key' => EndCauseEnum::STILL_LIVING,
                        'shortName' => 'translated still living',
                        'name' => 'translated still living',
                        'description' => 'translated still living description',
                    ],
                ],
            ],
        ];

        self::assertIsArray($data);
        self::assertSame($expected, $data);
    }

    public function testStatisticGainsPreviewsPendingStatisticsWhenDaedalusIsNotFinished(): void
    {
        $characterConfig = new CharacterConfig();
        $characterConfig->setName(CharacterEnum::ELEESHA);

        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn(7);

        $closedDaedalus = $this->createMock(ClosedDaedalus::class);
        $closedDaedalus->method('getId')->willReturn(42);

        $daedalusInfo = $this->createMock(DaedalusInfo::class);
        $daedalusInfo->method('isDaedalusFinished')->willReturn(false);
        $daedalusInfo->method('getClosedDaedalus')->willReturn($closedDaedalus);

        $daedalus = $this->createMock(Daedalus::class);
        $daedalus->method('getDaedalusInfo')->willReturn($daedalusInfo);
        $daedalus->method('getLanguage')->willReturn(LanguageEnum::FRENCH);

        $player = $this->createMock(Player::class);
        $playerInfo = new PlayerInfo($player, new User(), $characterConfig);
        $playerInfo->setGameStatus(GameStatusEnum::FINISHED);
        $player->method('getName')->willReturn(CharacterEnum::ELEESHA);
        $player->method('getPlayerInfo')->willReturn($playerInfo);
        $player->method('getDaedalus')->willReturn($daedalus);
        $player->method('getUser')->willReturn($user);
        $daedalus->method('getPlayers')->willReturn(new PlayerCollection([$player]));

        $statisticConfig = new StatisticConfig(
            StatisticEnum::CAT_CUDDLED,
            StatisticStrategyEnum::INCREMENT,
            false
        );
        $pendingStatistic = new PendingStatistic($statisticConfig, userId: 7, closedDaedalusId: 42, count: 3);

        $pendingStatisticRepository = $this->createMock(PendingStatisticRepositoryInterface::class);
        $pendingStatisticRepository
            ->expects(self::once())
            ->method('findAllByClosedDaedalusIdAndUserId')
            ->with(42, 7)
            ->willReturn([$pendingStatistic]);
        $pendingStatisticRepository->expects(self::never())->method('delete');
        $pendingStatisticRepository->expects(self::never())->method('save');

        $translationService = \Mockery::mock(TranslationServiceInterface::class);
        $translationService->shouldReceive('translate')->andReturn('translated');

        $normalizer = new DeadPlayerNormalizer($translationService, $pendingStatisticRepository, $this->statisticRepository);
        $normalizer->setNormalizer($this->createEchoingNormalizer());

        $data = $normalizer->normalize($player, null, ['currentPlayer' => $player]);

        self::assertCount(1, $data['statisticGains']);

        /** @var StatisticGain $gain */
        $gain = $data['statisticGains'][0];
        self::assertSame(StatisticEnum::CAT_CUDDLED, $gain->getStatisticKey());
        self::assertSame(3, $gain->getCount());
        self::assertSame(0, $gain->getExisting());
    }

    public function testStatisticGainsSkipsPendingPreviewWhenDaedalusIsFinished(): void
    {
        $characterConfig = new CharacterConfig();
        $characterConfig->setName(CharacterEnum::ELEESHA);

        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn(7);

        $daedalusInfo = $this->createMock(DaedalusInfo::class);
        $daedalusInfo->method('isDaedalusFinished')->willReturn(true);

        $daedalus = $this->createMock(Daedalus::class);
        $daedalus->method('getDaedalusInfo')->willReturn($daedalusInfo);
        $daedalus->method('getLanguage')->willReturn(LanguageEnum::FRENCH);

        $player = $this->createMock(Player::class);
        $playerInfo = new PlayerInfo($player, new User(), $characterConfig);
        $playerInfo->setGameStatus(GameStatusEnum::FINISHED);
        $closedPlayer = $playerInfo->getClosedPlayer();
        $closedPlayer->recordStatisticGain(StatisticEnum::COFFEE_TAKEN, 5);

        $player->method('getName')->willReturn(CharacterEnum::ELEESHA);
        $player->method('getPlayerInfo')->willReturn($playerInfo);
        $player->method('getDaedalus')->willReturn($daedalus);
        $player->method('getUser')->willReturn($user);
        $daedalus->method('getPlayers')->willReturn(new PlayerCollection([$player]));

        $pendingStatisticRepository = $this->createMock(PendingStatisticRepositoryInterface::class);
        $pendingStatisticRepository->expects(self::never())->method('findAllByClosedDaedalusIdAndUserId');

        $translationService = \Mockery::mock(TranslationServiceInterface::class);
        $translationService->shouldReceive('translate')->andReturn('translated');

        $normalizer = new DeadPlayerNormalizer($translationService, $pendingStatisticRepository, $this->statisticRepository);
        $normalizer->setNormalizer($this->createEchoingNormalizer());

        $data = $normalizer->normalize($player, null, ['currentPlayer' => $player]);

        self::assertCount(1, $data['statisticGains']);

        /** @var StatisticGain $gain */
        $gain = $data['statisticGains'][0];
        self::assertSame(StatisticEnum::COFFEE_TAKEN, $gain->getStatisticKey());
        self::assertSame(5, $gain->getCount());
        self::assertSame(0, $gain->getExisting());
    }

    public function testMaxStrategyStatisticGainIsExcludedWhenNotANewRecord(): void
    {
        $data = $this->normalizeMaxStrategyPendingStatistic(pendingCount: 3, existingRecordCount: 5);

        self::assertSame([], $data['statisticGains']);
    }

    public function testMaxStrategyStatisticGainIsExcludedWhenEqualToTheRecord(): void
    {
        $data = $this->normalizeMaxStrategyPendingStatistic(pendingCount: 5, existingRecordCount: 5);

        self::assertSame([], $data['statisticGains']);
    }

    public function testMaxStrategyStatisticGainIsIncludedWhenItBeatsTheRecord(): void
    {
        $data = $this->normalizeMaxStrategyPendingStatistic(pendingCount: 9, existingRecordCount: 5);

        self::assertCount(1, $data['statisticGains']);

        /** @var StatisticGain $gain */
        $gain = $data['statisticGains'][0];
        self::assertSame(StatisticEnum::EDEN_BIODIVERSITY, $gain->getStatisticKey());
        self::assertSame(9, $gain->getCount());
        self::assertSame(5, $gain->getExisting());
    }

    public function testMaxStrategyStatisticGainIsIncludedWhenThereIsNoExistingRecord(): void
    {
        $data = $this->normalizeMaxStrategyPendingStatistic(pendingCount: 3, existingRecordCount: null);

        self::assertCount(1, $data['statisticGains']);

        /** @var StatisticGain $gain */
        $gain = $data['statisticGains'][0];
        self::assertSame(StatisticEnum::EDEN_BIODIVERSITY, $gain->getStatisticKey());
        self::assertSame(3, $gain->getCount());
        self::assertSame(0, $gain->getExisting());
    }

    private function normalizeMaxStrategyPendingStatistic(int $pendingCount, ?int $existingRecordCount): array
    {
        $characterConfig = new CharacterConfig();
        $characterConfig->setName(CharacterEnum::ELEESHA);

        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn(7);

        $closedDaedalus = $this->createMock(ClosedDaedalus::class);
        $closedDaedalus->method('getId')->willReturn(42);

        $daedalusInfo = $this->createMock(DaedalusInfo::class);
        $daedalusInfo->method('isDaedalusFinished')->willReturn(false);
        $daedalusInfo->method('getClosedDaedalus')->willReturn($closedDaedalus);

        $daedalus = $this->createMock(Daedalus::class);
        $daedalus->method('getDaedalusInfo')->willReturn($daedalusInfo);
        $daedalus->method('getLanguage')->willReturn(LanguageEnum::FRENCH);

        $player = $this->createMock(Player::class);
        $playerInfo = new PlayerInfo($player, new User(), $characterConfig);
        $playerInfo->setGameStatus(GameStatusEnum::FINISHED);
        $player->method('getName')->willReturn(CharacterEnum::ELEESHA);
        $player->method('getPlayerInfo')->willReturn($playerInfo);
        $player->method('getDaedalus')->willReturn($daedalus);
        $player->method('getUser')->willReturn($user);
        $daedalus->method('getPlayers')->willReturn(new PlayerCollection([$player]));

        $statisticConfig = new StatisticConfig(
            StatisticEnum::EDEN_BIODIVERSITY,
            StatisticStrategyEnum::MAX,
            true
        );
        $pendingStatistic = new PendingStatistic($statisticConfig, userId: 7, closedDaedalusId: 42, count: $pendingCount);

        $pendingStatisticRepository = $this->createMock(PendingStatisticRepositoryInterface::class);
        $pendingStatisticRepository->method('findAllByClosedDaedalusIdAndUserId')->with(42, 7)->willReturn([$pendingStatistic]);

        $existingStatistic = $existingRecordCount === null
            ? null
            : new Statistic(config: $statisticConfig, userId: 7, count: $existingRecordCount);

        $statisticRepository = $this->createMock(StatisticRepositoryInterface::class);
        $statisticRepository->method('findByNameAndUserIdOrNull')->with(StatisticEnum::EDEN_BIODIVERSITY, 7)->willReturn($existingStatistic);

        $translationService = \Mockery::mock(TranslationServiceInterface::class);
        $translationService->shouldReceive('translate')->andReturn('translated');

        $normalizer = new DeadPlayerNormalizer($translationService, $pendingStatisticRepository, $statisticRepository);
        $normalizer->setNormalizer($this->createEchoingNormalizer());

        return $normalizer->normalize($player, null, ['currentPlayer' => $player]);
    }

    private function createEchoingNormalizer(): NormalizerInterface
    {
        $normalizer = $this->createMock(NormalizerInterface::class);
        $normalizer->method('normalize')->willReturnCallback(static fn ($object) => $object);
        $normalizer->method('supportsNormalization')->willReturn(true);

        return $normalizer;
    }
}
