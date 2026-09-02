<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Achievement\TestDoubles;

use Mush\Achievement\Entity\Achievement;
use Mush\Achievement\Entity\AchievementConfig;
use Mush\Achievement\Entity\Statistic;
use Mush\Achievement\Enum\AchievementEnum;
use Mush\Achievement\Repository\AchievementRepositoryInterface;

final class InMemoryAchievementRepository implements AchievementRepositoryInterface
{
    /** @var array<string, Achievement> */
    private array $achievements = [];

    public function existsForStatisticAndConfig(int $statisticId, AchievementConfig $config): bool
    {
        foreach ($this->achievements as $achievement) {
            if ($achievement->getStatisticId() === $statisticId && $achievement->getConfig() === $config) {
                return true;
            }
        }

        return false;
    }

    public function save(Achievement $achievement): void
    {
        foreach ($this->achievements as $key => $value) {
            if ($value->getName() === $achievement->getName() && $value->getStatisticId() === $achievement->getStatisticId()) {
                $this->achievements[$key] = $this->copy($achievement);

                return;
            }
        }

        $this->achievements[] = $this->copy($achievement);
    }

    public function delete(Achievement $achievement): void {}

    public function findOneByNameOrNull(AchievementEnum $name): ?Achievement
    {
        foreach ($this->achievements as $achievement) {
            if ($achievement->getName() === $name) {
                return $this->copy($achievement);
            }
        }

        return null;
    }

    public function findAllByStatistic(Statistic $statistic): array
    {
        return array_filter(
            $this->achievements,
            static fn (Achievement $achievement) => $achievement->getStatisticId() === $statistic->getId()
        );
    }

    private function copy(Achievement $achievement): Achievement
    {
        return new Achievement(
            $achievement->getConfig(),
            $achievement->getStatisticId()
        );
    }
}
