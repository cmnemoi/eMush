<?php

declare(strict_types=1);

namespace Mush\Player\Controller;

use Mush\Player\Query\UserShipsHistoryFilterOptionsQuery;
use Mush\Player\Query\UserShipsHistoryFilterOptionsQueryHandler;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Player')]
final class UserShipsHistoryFilterOptionsController extends AbstractController
{
    public function __construct(private UserShipsHistoryFilterOptionsQueryHandler $queryHandler) {}

    /**
     * Get the end causes and highlights found in a user's ships history, to only offer filters that can match.
     */
    #[OA\Parameter(name: 'userId', description: 'User UUID', in: 'query', required: true, example: 1)]
    #[Route('/players/ships-history/filter-options', methods: ['GET'])]
    public function __invoke(#[MapQueryString] UserShipsHistoryFilterOptionsQuery $query): JsonResponse
    {
        return $this->json($this->queryHandler->execute($query));
    }
}
