<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Mush\Player\Entity\Player;
use Mush\Player\ViewModel\UserSupernovaeViewModel;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class UserSupernovaeQueryHandlerCest extends AbstractFunctionalTest
{
    private UserSupernovaeQueryHandler $queryHandler;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->queryHandler = $I->grabService(UserSupernovaeQueryHandler::class);
    }

    public function shouldAwardGoldToTheBestScoreAndSilverToTheSecond(FunctionalTester $I): void
    {
        // given Kuan Ti and Chun ended a finished ship with 10 and 5 triumph
        $this->givenPlayerEndedTheShipWithTriumph($this->kuanTi, 10, $I);
        $this->givenPlayerEndedTheShipWithTriumph($this->chun, 5, $I);
        $this->givenTheShipIsFinished($I);

        // then Kuan Ti has a gold supernova and Chun a silver one
        $I->assertEquals(new UserSupernovaeViewModel(gold: 1, silver: 0, bronze: 0, discovered: 0, special: 0, normal: 0), $this->whenGettingSupernovaeOf($this->kuanTi));
        $I->assertEquals(new UserSupernovaeViewModel(gold: 0, silver: 1, bronze: 0, discovered: 0, special: 0, normal: 0), $this->whenGettingSupernovaeOf($this->chun));
    }

    public function shouldNotAwardSupernovaeForUnfinishedShips(FunctionalTester $I): void
    {
        // given Kuan Ti has the best score of a ship that is not finished
        $this->givenPlayerEndedTheShipWithTriumph($this->kuanTi, 10, $I);
        $this->givenPlayerEndedTheShipWithTriumph($this->chun, 5, $I);

        // then Kuan Ti has no supernova
        $I->assertEquals(new UserSupernovaeViewModel(gold: 0, silver: 0, bronze: 0, discovered: 0, special: 0, normal: 0), $this->whenGettingSupernovaeOf($this->kuanTi));
    }

    private function givenPlayerEndedTheShipWithTriumph(Player $player, int $triumph, FunctionalTester $I): void
    {
        $closedPlayer = $player->getPlayerInfo()->getClosedPlayer();
        $closedPlayer->setClosedDaedalus($this->daedalus->getDaedalusInfo()->getClosedDaedalus());
        $closedPlayer->setTriumph($triumph);
        $I->haveInRepository($closedPlayer);
    }

    private function givenTheShipIsFinished(FunctionalTester $I): void
    {
        $closedDaedalus = $this->daedalus->getDaedalusInfo()->getClosedDaedalus();
        $closedDaedalus->setFinishedAt(new \DateTime());
        $I->haveInRepository($closedDaedalus);
    }

    private function whenGettingSupernovaeOf(Player $player): UserSupernovaeViewModel
    {
        return $this->queryHandler->execute(new UserSupernovaeQuery(userId: $player->getUser()->getUserId()));
    }
}
