<?php

declare(strict_types=1);

namespace Mush\Chat\Repository;

use Mush\Chat\Entity\Tip;
use Mush\Player\Entity\Player;

interface TipRepositoryInterface
{
    /** @return array<Tip> */
    public function findByPlayer(Player $player): array;

    public function deleteByPlayerAndType(Player $player, string $type): void;

    public function alreadyExist(Tip $tip): bool;

    public function save(Tip $tip): void;

    public function deleteByPlayer(Player $player): void;
}
