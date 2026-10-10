<?php

declare(strict_types=1);

namespace Mush\Player\Controller;

use Mush\Player\Query\UserSupernovaeQuery;
use Mush\Player\Query\UserSupernovaeQueryHandler;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Player')]
final class UserSupernovaeController extends AbstractController
{
    public function __construct(private UserSupernovaeQueryHandler $queryHandler) {}

    /**
     * Get the number of supernovae of each kind a user was awarded.
     */
    #[OA\Parameter(name: 'userId', description: 'User UUID', in: 'query', required: true, example: 1)]
    #[Route('/players/supernovae', methods: ['GET'])]
    public function __invoke(#[MapQueryString] UserSupernovaeQuery $query): JsonResponse
    {
        return $this->json($this->queryHandler->execute($query));
    }
}
