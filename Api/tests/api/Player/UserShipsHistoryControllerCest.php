<?php

declare(strict_types=1);

namespace Mush\tests\api\Player;

use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Service\DaedalusServiceInterface;
use Mush\Game\Entity\GameConfig;
use Mush\Game\Enum\CharacterEnum;
use Mush\Game\Enum\GameConfigEnum;
use Mush\Game\Enum\LanguageEnum;
use Mush\Player\Enum\EndCauseEnum;
use Mush\Player\Service\PlayerServiceInterface;
use Mush\Tests\ApiTester;
use Mush\User\Entity\User;

final class UserShipsHistoryControllerCest
{
    private DaedalusServiceInterface $daedalusService;
    private PlayerServiceInterface $playerService;
    private GameConfig $gameConfig;
    private User $user;
    private Daedalus $daedalus;

    public function _before(ApiTester $I): void
    {
        $this->user = $I->loginUser('default');
        $this->daedalusService = $I->grabService(DaedalusServiceInterface::class);
        $this->playerService = $I->grabService(PlayerServiceInterface::class);
        $this->gameConfig = $I->grabEntityFromRepository(GameConfig::class, ['name' => GameConfigEnum::DEFAULT]);
    }

    public function shouldReturnUserShipsHistory(ApiTester $I): void
    {
        $this->givenDaedalusIsCreatedWithPlayerAndEnded($I);

        $this->whenIRequestUserShipsHistory($I);

        $this->thenResponseShouldContainShipsHistoryData($I);
    }

    public function shouldFilterSharedShipsOnAuthenticatedViewerOnly(ApiTester $I): void
    {
        $this->givenDaedalusIsCreatedWithPlayerAndEnded($I);

        $this->whenIRequestUserShipsHistoryWithFilters($I, ['sharedWithViewer' => 'true', 'viewerUserId' => 'forged-user-id']);

        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['totalItems' => 1]);
    }

    public function shouldReturnShipsMatchingQueryStringFilters(ApiTester $I): void
    {
        $this->givenDaedalusIsCreatedWithPlayerAndEnded($I);

        $this->whenIRequestUserShipsHistoryWithFilters($I, [
            'shipDays' => ['operator' => 'gte', 'value' => '0'],
            'shipEndCause' => EndCauseEnum::DAEDALUS_DESTROYED,
            'wasMush' => 'false',
            'highlightCounts' => [['highlight' => 'mush', 'operator' => 'eq', 'value' => '0']],
        ]);

        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['totalItems' => 1]);
    }

    public function shouldNotReturnShipsNotMatchingQueryStringFilters(ApiTester $I): void
    {
        $this->givenDaedalusIsCreatedWithPlayerAndEnded($I);

        $this->whenIRequestUserShipsHistoryWithFilters($I, [
            'achievedHighlights' => ['pilgred'],
        ]);

        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['data' => [], 'totalItems' => 0]);
    }

    public function shouldRejectCountFilterOnUncountedHighlight(ApiTester $I): void
    {
        $this->whenIRequestUserShipsHistoryWithFilters($I, [
            'highlightCounts' => [['highlight' => 'pilgred', 'operator' => 'gte', 'value' => '1']],
        ]);

        $I->seeResponseCodeIs(404);
    }

    public function shouldRejectNegativeNumberFilter(ApiTester $I): void
    {
        $this->whenIRequestUserShipsHistoryWithFilters($I, [
            'triumph' => ['operator' => 'gte', 'value' => '-1'],
        ]);

        $I->seeResponseCodeIs(404);
    }

    public function shouldRejectNumberFilterAboveMaximum(ApiTester $I): void
    {
        $this->whenIRequestUserShipsHistoryWithFilters($I, [
            'highlightCounts' => [['highlight' => 'mush', 'operator' => 'gte', 'value' => '1000000']],
        ]);

        $I->seeResponseCodeIs(404);
    }

    public function shouldAcceptSortFromQueryString(ApiTester $I): void
    {
        $this->givenDaedalusIsCreatedWithPlayerAndEnded($I);

        $this->whenIRequestUserShipsHistoryWithFilters($I, ['sortBy' => 'spores_extracted', 'sortDirection' => 'asc']);

        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['totalItems' => 1]);
    }

    public function shouldRejectSortByUncountedHighlight(ApiTester $I): void
    {
        $this->whenIRequestUserShipsHistoryWithFilters($I, ['sortBy' => 'pilgred']);

        $I->seeResponseCodeIs(404);
    }

    private function givenDaedalusIsCreatedWithPlayerAndEnded(ApiTester $I): void
    {
        $this->daedalus = $this->daedalusService->createDaedalus($this->gameConfig, 'my_daedalus', LanguageEnum::FRENCH);
        $this->daedalus->addAvailableCharacter($this->gameConfig->getCharactersConfig()->getByNameOrThrow(CharacterEnum::ANDIE));
        $I->haveInRepository($this->daedalus);
        $this->playerService->createPlayer($this->daedalus, $this->user, CharacterEnum::ANDIE);
        $this->daedalusService->endDaedalus($this->daedalus, EndCauseEnum::DAEDALUS_DESTROYED, new \DateTime());
    }

    private function whenIRequestUserShipsHistory(ApiTester $I): void
    {
        $I->sendGetRequest('/players/ships-history', [
            'userId' => $this->user->getUserId(),
            'page' => 1,
            'itemsPerPage' => 10,
            'language' => LanguageEnum::FRENCH,
        ]);
    }

    private function whenIRequestUserShipsHistoryWithFilters(ApiTester $I, array $filters): void
    {
        $I->sendGetRequest('/players/ships-history', [
            'userId' => $this->user->getUserId(),
            'page' => 1,
            'itemsPerPage' => 10,
            'language' => LanguageEnum::FRENCH,
            ...$filters,
        ]);
    }

    private function thenResponseShouldContainShipsHistoryData(ApiTester $I): void
    {
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson([
            'data' => [
                'character' => 'andie',
                'highlights' => [],
                'triumph' => '0 :triumph:',
                'endCause' => 'Daedalus détruit',
                'shipEndCauseKey' => 'daedalus_destroyed',
                'daedalusId' => $this->daedalus->getDaedalusInfo()->getClosedDaedalus()->getId(),
            ],
            'totalItems' => 1,
        ]);
    }
}
