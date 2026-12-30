<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Mush\Player\Enum\ComparisonOperatorEnum;
use Mush\Player\Enum\EndCauseEnum;
use Mush\Player\Enum\ShipHighlightEnum;
use Mush\Player\ViewModel\ShipHighlightViewModel;
use Mush\Player\ViewModel\UserShipsHistoryViewModel;
use Mush\Project\Enum\ProjectName;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;
use Mush\User\Entity\User;

/**
 * @internal
 */
final class UserShipsHistoryQueryHandlerCest extends AbstractFunctionalTest
{
    private UserShipsHistoryQueryHandler $queryHandler;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->queryHandler = $I->grabService(UserShipsHistoryQueryHandler::class);
    }

    public function shouldBeEmptyIfDaedalusIsNotFinished(FunctionalTester $I): void
    {
        // given
        $closedDaedalus = $this->daedalus->getDaedalusInfo()->getClosedDaedalus();
        $this->kuanTi->getPlayerInfo()->getClosedPlayer()->setClosedDaedalus($closedDaedalus);
        $I->haveInRepository($this->kuanTi->getPlayerInfo()->getClosedPlayer());

        // when
        $result = $this->whenGettingUserShipsHistory($this->kuanTi->getUser());

        // then
        $I->assertCount(0, $result['data']);
    }

    public function shouldNotBeEmptyIfDaedalusCheated(FunctionalTester $I): void
    {
        // given
        $closedDaedalus = $this->daedalus->getDaedalusInfo()->getClosedDaedalus();
        $closedDaedalus->setFinishedAt(new \DateTime('now'))->switchIsCheater();
        $this->kuanTi->getPlayerInfo()->getClosedPlayer()->setClosedDaedalus($closedDaedalus);
        $I->haveInRepository($this->kuanTi->getPlayerInfo()->getClosedPlayer());

        // when
        $result = $this->whenGettingUserShipsHistory($this->kuanTi->getUser());

        // then
        $I->assertCount(1, $result['data']);
    }

    public function shouldReturnShipsHistoryIfUserHasPastGames(FunctionalTester $I): void
    {
        // given
        $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->incrementExplorationsStarted(1);
        $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->incrementSporesCreated(3);
        $this->daedalus->getDaedalusInfo()->getDaedalusProjectsStatistics()->addCompletedProject(
            $this->daedalus->getProjectByName(ProjectName::ANTISPORE_GAS)
        );
        $this->daedalus->getDaedalusInfo()->getDaedalusProjectsStatistics()->addCompletedProject(
            $this->daedalus->getProjectByName(ProjectName::PLASMA_SHIELD)
        );
        $this->kuanTi->setTriumph(150);
        $this->kuanTi->getPlayerInfo()->getClosedPlayer()->setEndCause(EndCauseEnum::ABANDONED);
        $this->kuanTi->getPlayerInfo()->getClosedPlayer()->setIsMush(true);

        $closedDaedalus = $this->daedalus->getDaedalusInfo()->getClosedDaedalus();
        $closedDaedalus->setFinishedAt(new \DateTime('now'));
        $this->kuanTi->getPlayerInfo()->getClosedPlayer()->setClosedDaedalus($closedDaedalus);
        $I->haveInRepository($this->kuanTi->getPlayerInfo()->getClosedPlayer());

        // when
        $result = $this->whenGettingUserShipsHistory($this->kuanTi->getUser());

        // then
        $I->assertEquals(
            expected: [
                'data' => [
                    new UserShipsHistoryViewModel(
                        character: 'kuan_ti',
                        dayDeath: 0,
                        cycleDeath: 0,
                        highlights: [
                            new ShipHighlightViewModel(ShipHighlightEnum::SPORES_EXTRACTED, 3),
                            new ShipHighlightViewModel(ShipHighlightEnum::PROJECTS, 1),
                            new ShipHighlightViewModel(ShipHighlightEnum::RESEARCHES, 1),
                            new ShipHighlightViewModel(ShipHighlightEnum::EXPLORATIONS, 1),
                            new ShipHighlightViewModel(ShipHighlightEnum::PLASMA_SHIELD),
                        ],
                        triumph: 150,
                        endCause: EndCauseEnum::ABANDONED,
                        shipEndDay: 0,
                        shipEndCycle: 0,
                        shipEndCause: EndCauseEnum::STILL_LIVING,
                        daedalusId: $this->daedalus->getDaedalusInfo()->getClosedDaedalus()->getId(),
                        playerWasMush: true,
                    ),
                ],
                'totalItems' => 1,
            ],
            actual: $result
        );
    }

    public function shouldKeepShipsSharedWithViewerWhenFilteringOnSharedShips(FunctionalTester $I): void
    {
        $this->givenKuanTiAndChunFinishedTheShip($I);

        $result = $this->whenGettingUserShipsHistoryAsViewer($this->kuanTi->getUser(), $this->chun->getUser(), sharedWithViewer: true);

        $I->assertEquals(1, $result['totalItems']);
    }

    public function shouldExcludeShipsSharedWithViewerWhenFilteringOnUnsharedShips(FunctionalTester $I): void
    {
        $this->givenKuanTiAndChunFinishedTheShip($I);

        $result = $this->whenGettingUserShipsHistoryAsViewer($this->kuanTi->getUser(), $this->chun->getUser(), sharedWithViewer: false);

        $I->assertEquals(0, $result['totalItems']);
    }

    public function shouldExcludeShipsNotSharedWithViewerWhenFilteringOnSharedShips(FunctionalTester $I): void
    {
        $this->givenKuanTiFinishedAFilterableShip($I);

        $result = $this->whenGettingUserShipsHistoryAsViewer($this->kuanTi->getUser(), $this->chun->getUser(), sharedWithViewer: true);

        $I->assertEquals(0, $result['totalItems']);
    }

    public function shouldKeepShipsNotSharedWithViewerWhenFilteringOnUnsharedShips(FunctionalTester $I): void
    {
        $this->givenKuanTiFinishedAFilterableShip($I);

        $result = $this->whenGettingUserShipsHistoryAsViewer($this->kuanTi->getUser(), $this->chun->getUser(), sharedWithViewer: false);

        $I->assertEquals(1, $result['totalItems']);
    }

    #[DataProvider('matchingFiltersDataProvider')]
    public function shouldKeepShipsMatchingFilters(FunctionalTester $I, Example $example): void
    {
        $this->givenKuanTiFinishedAFilterableShip($I);

        $result = $this->whenGettingUserShipsHistoryWithFilters($this->kuanTi->getUser(), $example['filters']);

        $I->assertCount(1, $result['data']);
        $I->assertEquals(1, $result['totalItems']);
    }

    #[DataProvider('notMatchingFiltersDataProvider')]
    public function shouldExcludeShipsNotMatchingFilters(FunctionalTester $I, Example $example): void
    {
        $this->givenKuanTiFinishedAFilterableShip($I);

        $result = $this->whenGettingUserShipsHistoryWithFilters($this->kuanTi->getUser(), $example['filters']);

        $I->assertCount(0, $result['data']);
        $I->assertEquals(0, $result['totalItems']);
    }

    /**
     * Ship ended on day 5 by a return to Sol, with 2 Mush aboard and the plasma shield built.
     * Kuan Ti was Mush, abandoned on day 5 with 42 triumph.
     */
    private function givenKuanTiFinishedAFilterableShip(FunctionalTester $I): void
    {
        $this->daedalus->setDay(5);
        $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->incrementMushAmount(2);
        $this->daedalus->getDaedalusInfo()->getDaedalusProjectsStatistics()->addCompletedProject(
            $this->daedalus->getProjectByName(ProjectName::PLASMA_SHIELD)
        );
        $this->kuanTi->setTriumph(42);

        $closedPlayer = $this->kuanTi->getPlayerInfo()->getClosedPlayer();
        $closedPlayer->setEndCause(EndCauseEnum::ABANDONED);
        $closedPlayer->setIsMush(true);
        $closedPlayer->setDayCycleDeath($this->daedalus);

        $closedDaedalus = $this->daedalus->getDaedalusInfo()->getClosedDaedalus();
        $closedDaedalus->updateEnd($this->daedalus, EndCauseEnum::SOL_RETURN);
        $closedDaedalus->setFinishedAt(new \DateTime('now'));
        $closedPlayer->setClosedDaedalus($closedDaedalus);
        $I->haveInRepository($closedPlayer);
    }

    private function givenKuanTiAndChunFinishedTheShip(FunctionalTester $I): void
    {
        $closedDaedalus = $this->daedalus->getDaedalusInfo()->getClosedDaedalus();
        $closedDaedalus->setFinishedAt(new \DateTime('now'));

        foreach ([$this->kuanTi, $this->chun] as $player) {
            $closedPlayer = $player->getPlayerInfo()->getClosedPlayer();
            $closedPlayer->setClosedDaedalus($closedDaedalus);
            $I->haveInRepository($closedPlayer);
        }
    }

    private function matchingFiltersDataProvider(): array
    {
        return [
            'no filter' => ['filters' => []],
            'ship days greater or equal' => ['filters' => ['shipDays' => new NumberFilter(ComparisonOperatorEnum::GREATER_OR_EQUAL, 5)]],
            'ship days less or equal' => ['filters' => ['shipDays' => new NumberFilter(ComparisonOperatorEnum::LESS_OR_EQUAL, 5)]],
            'player days equal' => ['filters' => ['playerDays' => new NumberFilter(ComparisonOperatorEnum::EQUAL, 5)]],
            'ship end cause' => ['filters' => ['shipEndCause' => EndCauseEnum::SOL_RETURN]],
            'player end cause' => ['filters' => ['playerEndCause' => EndCauseEnum::ABANDONED]],
            'was mush' => ['filters' => ['wasMush' => true]],
            'triumph equal' => ['filters' => ['triumph' => new NumberFilter(ComparisonOperatorEnum::EQUAL, 42)]],
            'highlight count' => ['filters' => ['highlightCounts' => [
                new HighlightCountFilter(ShipHighlightEnum::MUSH, ComparisonOperatorEnum::GREATER_OR_EQUAL, 2),
                new HighlightCountFilter(ShipHighlightEnum::PROJECTS, ComparisonOperatorEnum::EQUAL, 1),
            ]]],
            'achieved highlight' => ['filters' => ['achievedHighlights' => [ShipHighlightEnum::PLASMA_SHIELD]]],
            'missed highlight' => ['filters' => ['missedHighlights' => [ShipHighlightEnum::PILGRED]]],
        ];
    }

    private function notMatchingFiltersDataProvider(): array
    {
        return [
            'ship days greater or equal' => ['filters' => ['shipDays' => new NumberFilter(ComparisonOperatorEnum::GREATER_OR_EQUAL, 6)]],
            'player days less or equal' => ['filters' => ['playerDays' => new NumberFilter(ComparisonOperatorEnum::LESS_OR_EQUAL, 4)]],
            'ship end cause' => ['filters' => ['shipEndCause' => EndCauseEnum::EDEN]],
            'player end cause' => ['filters' => ['playerEndCause' => EndCauseEnum::DEPRESSION]],
            'was human' => ['filters' => ['wasMush' => false]],
            'triumph greater or equal' => ['filters' => ['triumph' => new NumberFilter(ComparisonOperatorEnum::GREATER_OR_EQUAL, 43)]],
            'highlight count' => ['filters' => ['highlightCounts' => [
                new HighlightCountFilter(ShipHighlightEnum::MUSH, ComparisonOperatorEnum::GREATER_OR_EQUAL, 2),
                new HighlightCountFilter(ShipHighlightEnum::EXPLORATIONS, ComparisonOperatorEnum::GREATER_OR_EQUAL, 1),
            ]]],
            'achieved highlight' => ['filters' => ['achievedHighlights' => [ShipHighlightEnum::PILGRED]]],
            'missed highlight' => ['filters' => ['missedHighlights' => [ShipHighlightEnum::PLASMA_SHIELD]]],
        ];
    }

    private function whenGettingUserShipsHistory(User $user): array
    {
        $query = new UserShipsHistoryQuery(
            userId: $user->getUserId(),
            page: 1,
            itemsPerPage: 10,
            language: 'fr'
        );

        return $this->queryHandler->execute($query);
    }

    private function whenGettingUserShipsHistoryAsViewer(User $user, User $viewer, bool $sharedWithViewer): array
    {
        $query = new UserShipsHistoryQuery(
            userId: $user->getUserId(),
            page: 1,
            itemsPerPage: 10,
            language: 'fr',
            sharedWithViewer: $sharedWithViewer,
            viewerUserId: $viewer->getUserId(),
        );

        return $this->queryHandler->execute($query);
    }

    private function whenGettingUserShipsHistoryWithFilters(User $user, array $filters): array
    {
        $query = new UserShipsHistoryQuery(
            $user->getUserId(),
            1,
            10,
            'fr',
            ...$filters,
        );

        return $this->queryHandler->execute($query);
    }
}
