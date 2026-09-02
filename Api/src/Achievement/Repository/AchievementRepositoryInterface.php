<?php

declare(strict_types=1);

namespace Mush\Achievement\Repository;

use Mush\Achievement\Entity\Achievement;
use Mush\Achievement\Entity\AchievementConfig;
use Mush\Achievement\Entity\Statistic;

interface AchievementRepositoryInterface
{
    public function existsForStatisticAndConfig(int $statisticId, AchievementConfig $config): bool;

    public function save(Achievement $achievement): void;

    public function delete(Achievement $achievement): void;

    /**
     * Return all achievement linked to that statistic.
     *
     * @return Achievement[]
     */
    public function findAllByStatistic(Statistic $statistic): array;
}
