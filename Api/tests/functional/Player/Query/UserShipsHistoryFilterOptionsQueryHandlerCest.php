<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Mush\Player\Enum\EndCauseEnum;
use Mush\Player\Enum\ShipHighlightEnum;
use Mush\Player\ViewModel\UserShipsHistoryFilterOptionsViewModel;
use Mush\Project\Enum\ProjectName;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class UserShipsHistoryFilterOptionsQueryHandlerCest extends AbstractFunctionalTest
{
    private UserShipsHistoryFilterOptionsQueryHandler $queryHandler;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->queryHandler = $I->grabService(UserShipsHistoryFilterOptionsQueryHandler::class);
    }

    public function shouldReturnTheEndCausesAndHighlightsOfFinishedShips(FunctionalTester $I): void
    {
        // given Kuan Ti was abandoned on a ship with 2 Mush and the plasma shield, which then returned to Sol
        $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->incrementMushAmount(2);
        $this->daedalus->getDaedalusInfo()->getDaedalusProjectsStatistics()->addCompletedProject(
            $this->daedalus->getProjectByName(ProjectName::PLASMA_SHIELD)
        );
        $this->givenKuanTiShipEnded(EndCauseEnum::SOL_RETURN, EndCauseEnum::ABANDONED, $I);
        $this->givenTheShipIsFinished($I);

        // then these end causes and highlights are available
        $I->assertEquals(
            new UserShipsHistoryFilterOptionsViewModel(
                shipEndCauses: [EndCauseEnum::SOL_RETURN],
                playerEndCauses: [EndCauseEnum::ABANDONED],
                highlights: [ShipHighlightEnum::MUSH->value, ShipHighlightEnum::PROJECTS->value, ShipHighlightEnum::PLASMA_SHIELD->value],
            ),
            $this->whenGettingFilterOptionsOfKuanTi(),
        );
    }

    public function shouldIgnoreUnfinishedShips(FunctionalTester $I): void
    {
        // given Kuan Ti was abandoned on a ship with 2 Mush which is not finished
        $this->daedalus->getDaedalusInfo()->getDaedalusStatistics()->incrementMushAmount(2);
        $this->givenKuanTiShipEnded(EndCauseEnum::SOL_RETURN, EndCauseEnum::ABANDONED, $I);

        // then no end cause nor highlight is available
        $I->assertEquals(
            new UserShipsHistoryFilterOptionsViewModel(shipEndCauses: [], playerEndCauses: [], highlights: []),
            $this->whenGettingFilterOptionsOfKuanTi(),
        );
    }

    private function givenKuanTiShipEnded(string $shipEndCause, string $playerEndCause, FunctionalTester $I): void
    {
        $closedDaedalus = $this->daedalus->getDaedalusInfo()->getClosedDaedalus();
        $closedDaedalus->updateEnd($this->daedalus, $shipEndCause);

        $closedPlayer = $this->kuanTi->getPlayerInfo()->getClosedPlayer();
        $closedPlayer->setEndCause($playerEndCause);
        $closedPlayer->setClosedDaedalus($closedDaedalus);
        $I->haveInRepository($closedPlayer);
    }

    private function givenTheShipIsFinished(FunctionalTester $I): void
    {
        $closedDaedalus = $this->daedalus->getDaedalusInfo()->getClosedDaedalus();
        $closedDaedalus->setFinishedAt(new \DateTime());
        $I->haveInRepository($closedDaedalus);
    }

    private function whenGettingFilterOptionsOfKuanTi(): UserShipsHistoryFilterOptionsViewModel
    {
        return $this->queryHandler->execute(new UserShipsHistoryFilterOptionsQuery($this->kuanTi->getUser()->getUserId()));
    }
}
