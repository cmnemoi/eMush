<?php

declare(strict_types=1);

namespace Mush\Achievement\Command;

use Doctrine\ORM\EntityManagerInterface;
use Mush\Achievement\Enum\StatisticEnum;
use Mush\Achievement\Repository\AchievementRepositoryInterface;
use Mush\Achievement\Repository\StatisticRepositoryInterface;
use Mush\Notification\Command\NotifyUserCommand;
use Mush\Notification\Enum\NotificationEnum;
use Mush\User\Repository\UserRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final readonly class DecrementUserStatisticCommandHandler
{
    public function __construct(
        private StatisticRepositoryInterface $statisticRepository,
        private AchievementRepositoryInterface $achievementRepository,
        private MessageBusInterface $commandBus,
        private UserRepositoryInterface $userRepository,
        private EntityManagerInterface $entityManager,
    ) {}

    public function __invoke(DecrementUserStatisticCommand $command): void
    {
        try {
            $this->entityManager->beginTransaction();

            if ($command->statisticName === StatisticEnum::NULL || $command->count <= 0) {
                return;
            }

            $statistic = $this->statisticRepository->findByNameAndUserIdOrNull($command->statisticName, $command->userId);
            if (!$statistic) {
                return;
            }

            $oldCount = $statistic->getCount();
            $statistic->decreaseCount($command->count);

            $achievement_array = $this->achievementRepository->findAllByStatistic($statistic);

            foreach ($achievement_array as $achievement) {
                if ($achievement->getConfig()->getUnlockThreshold() > $statistic->getCount()) {
                    $this->sendNotificationForAchievementLost($statistic->getUserId(), $command->language, $achievement->getName()->value);
                    $this->achievementRepository->delete($achievement);
                }
            }

            if ($statistic->getCount() <= 0) {
                $this->statisticRepository->delete($statistic);
            } else {
                $this->statisticRepository->save($statistic);
            }

            $this->sendNotificationForStatisticLost($statistic->getUserId(), $command->language, $statistic->getConfig()->getName()->value, $statistic->getCount() > 0 ? $command->count : $oldCount);

            $this->entityManager->commit();
        } catch (\Throwable $throwable) {
            $this->entityManager->rollback();

            throw $throwable;
        }
    }

    private function sendNotificationForAchievementLost(int $user, string $language, string $achievement): void
    {
        $this->commandBus->dispatch(
            new NotifyUserCommand(
                notification: NotificationEnum::ACHIEVEMENT_LOST,
                user: $this->userRepository->findOneByIdOrThrow($user),
                language: $language,
                translationParameters: ['achievement' => $achievement, 'gender' => 'other'],
            )
        );
    }

    private function sendNotificationForStatisticLost(int $user, string $language, string $statistic, int $count): void
    {
        $this->commandBus->dispatch(
            new NotifyUserCommand(
                notification: NotificationEnum::STATISTIC_LOST,
                user: $this->userRepository->findOneByIdOrThrow($user),
                language: $language,
                translationParameters: ['statistic' => $statistic, 'count' => $count],
            )
        );
    }
}
