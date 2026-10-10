<?php

declare(strict_types=1);

namespace Mush\Player\Query;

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
                            new ShipHighlightViewModel(ShipHighlightEnum::MUSH, 0),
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
}
