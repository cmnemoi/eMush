<?php

declare(strict_types=1);

namespace Mush\Player\Controller;

use Mush\Game\Enum\LanguageEnum;
use Mush\Player\Query\UserShipsHistoryQuery;
use Mush\Player\Query\UserShipsHistoryQueryHandler;
use Mush\User\Entity\User;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Player')]
final class UserShipsHistoryController extends AbstractController
{
    public function __construct(private UserShipsHistoryQueryHandler $queryHandler) {}

    /**
     * Get user ships history.
     */
    #[OA\Parameter(
        name: 'userId',
        in: 'query',
        description: 'User UUID',
        required: true,
        example: 1,
    )]
    #[OA\Parameter(
        name: 'page',
        in: 'query',
        description: 'Page number',
        required: true,
        example: 1,
    )]
    #[OA\Parameter(
        name: 'itemsPerPage',
        in: 'query',
        description: 'Number of items per page',
        required: true,
        example: 6,
    )]
    #[OA\Parameter(
        name: 'language',
        in: 'query',
        description: 'Language',
        required: true,
        example: LanguageEnum::ENGLISH,
    )]
    #[OA\Parameter(name: 'shipDays', description: 'Ship end day filter, as operator (gte, lte, eq) and value', in: 'query', required: false, style: 'deepObject')]
    #[OA\Parameter(name: 'playerDays', description: 'Character end day filter, as operator (gte, lte, eq) and value', in: 'query', required: false, style: 'deepObject')]
    #[OA\Parameter(name: 'shipEndCause', description: 'Ship end cause', in: 'query', required: false)]
    #[OA\Parameter(name: 'playerEndCause', description: 'Character end cause', in: 'query', required: false)]
    #[OA\Parameter(name: 'wasMush', description: 'true for ships where the character was Mush, false for ships where they were human', in: 'query', required: false)]
    #[OA\Parameter(name: 'triumph', description: 'Character triumph filter, as operator (gte, lte, eq) and value', in: 'query', required: false, style: 'deepObject')]
    #[OA\Parameter(name: 'highlightCounts', description: 'Counted highlight filters, as highlight, operator (gte, lte, eq) and value', in: 'query', required: false, style: 'deepObject')]
    #[OA\Parameter(name: 'achievedHighlights', description: 'Uncounted highlights the ship must have', in: 'query', required: false)]
    #[OA\Parameter(name: 'missedHighlights', description: 'Uncounted highlights the ship must not have', in: 'query', required: false)]
    #[OA\Parameter(name: 'sharedWithViewer', description: 'true for ships the authenticated user was also aboard, false for ships they were not', in: 'query', required: false)]
    #[OA\Parameter(name: 'sortBy', description: 'finished_at (default), ship_days, player_days, triumph or a counted highlight', in: 'query', required: false)]
    #[OA\Parameter(name: 'sortDirection', description: 'asc or desc (default)', in: 'query', required: false)]
    #[Route('/players/ships-history', methods: ['GET'])]
    public function __invoke(#[MapQueryString] UserShipsHistoryQuery $userShipsHistoryQuery): JsonResponse
    {
        /** @var ?User $viewer */
        $viewer = $this->getUser();
        $results = $this->queryHandler->execute($userShipsHistoryQuery->withViewerUserId($viewer?->getUserId()));

        return $this->json($results, context: ['language' => $userShipsHistoryQuery->language]);
    }
}
