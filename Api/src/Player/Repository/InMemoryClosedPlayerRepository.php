<?php

declare(strict_types=1);

namespace Mush\Player\Repository;

use Mush\Player\Entity\ClosedPlayer;

final class InMemoryClosedPlayerRepository implements ClosedPlayerRepositoryInterface
{
    private array $closedPlayers = [];

    public function save(ClosedPlayer $closedPlayer): void
    {
        $this->closedPlayers[$closedPlayer->getId()] = $closedPlayer;
    }

    public function findOneByUserIdAndClosedDaedalusId(int $userId, int $closedDaedalusId): ?ClosedPlayer
    {
        foreach ($this->closedPlayers as $closedPlayer) {
            if ($closedPlayer->getUser()->getId() === $userId && $closedPlayer->getClosedDaedalusId() === $closedDaedalusId) {
                return $closedPlayer;
            }
        }

        return null;
    }

    public function clear(): void
    {
        $this->closedPlayers = [];
    }
}
