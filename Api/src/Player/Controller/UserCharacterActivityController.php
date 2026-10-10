<?php

declare(strict_types=1);

namespace Mush\Player\Controller;

use Mush\Game\Enum\LanguageEnum;
use Mush\Player\Query\UserCharacterActivityQuery;
use Mush\Player\Query\UserCharacterActivityQueryHandler;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Player')]
final class UserCharacterActivityController extends AbstractController
{
    public function __construct(private UserCharacterActivityQueryHandler $queryHandler) {}

    /**
     * Get the ships and cycles played and the skills picked by a user for each character, Mush included.
     */
    #[OA\Parameter(
        name: 'userId',
        description: 'User UUID',
        in: 'query',
        required: true,
        example: 1,
    )]
    #[OA\Parameter(
        name: 'language',
        description: 'Language',
        in: 'query',
        required: true,
        example: LanguageEnum::ENGLISH,
    )]
    #[Route('/players/character-activity', methods: ['GET'])]
    public function __invoke(#[MapQueryString] UserCharacterActivityQuery $query): JsonResponse
    {
        return $this->json($this->queryHandler->execute($query), context: ['language' => $query->language]);
    }
}
