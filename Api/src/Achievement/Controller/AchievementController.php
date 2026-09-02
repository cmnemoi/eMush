<?php

declare(strict_types=1);

namespace Mush\Achievement\Controller;

use Mush\Achievement\Command\DecrementUserStatisticCommand;
use Mush\Achievement\Command\UpdateUserStatisticCommand;
use Mush\Achievement\Query\GetUserAchievementsQuery;
use Mush\Achievement\Query\GetUserStatisticsQuery;
use Mush\Achievement\Services\PublishPendingStatisticsService;
use Mush\Daedalus\Entity\ClosedDaedalus;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag(name: 'Achievement')]
#[AsController]
final class AchievementController extends AbstractController
{
    public function __construct(private MessageBusInterface $queryBus, private MessageBusInterface $commandBus, private PublishPendingStatisticsService $publishPendingStatisticsService) {}

    #[Route('/statistics', methods: ['GET'])]
    public function getUserStatisticsEndpoint(#[MapQueryString] GetUserStatisticsQuery $query): JsonResponse
    {
        $statistics = $this->queryBus->dispatch($query)->last(HandledStamp::class)?->getResult();

        return $this->json($statistics, status: Response::HTTP_OK, context: $query->toNormalizationContext());
    }

    #[Route('/achievements', methods: ['GET'])]
    public function getUserAchievementsEndpoint(#[MapQueryString] GetUserAchievementsQuery $query): JsonResponse
    {
        $achievements = $this->queryBus->dispatch($query)->last(HandledStamp::class)?->getResult();

        return $this->json($achievements, status: Response::HTTP_OK, context: $query->toNormalizationContext());
    }

    #[Route('/statistics/update', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function incrementUserAchievementEndpoint(#[MapRequestPayload] UpdateUserStatisticCommand $command): JsonResponse
    {
        $this->commandBus->dispatch($command);

        return $this->json(
            data: ['message' => "Statistic {$command->statisticName->value} updated successfully for user {$command->userId} to {$command->count}"],
            status: Response::HTTP_OK
        );
    }

    #[Route('/statistics/reduce', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function decrementUserAchievementEndpoint(#[MapRequestPayload] DecrementUserStatisticCommand $command): JsonResponse
    {
        $this->commandBus->dispatch($command);

        return $this->json(
            data: ['message' => "{$command->count} Statistics {$command->statisticName->value} removed successfully for user {$command->userId}."],
            status: Response::HTTP_OK
        );
    }

    #[Route('/statistics/deliver/{daedalus}', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function deliverPendingStatistics(ClosedDaedalus $daedalus): JsonResponse
    {
        $this->publishPendingStatisticsService->fromClosedDaedalus($daedalus->getId());

        return $this->json(
            data: ['message' => 'Stats delivered successfully'],
            status: Response::HTTP_OK
        );
    }
}
