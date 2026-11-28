<?php

declare(strict_types=1);

namespace Mush\Chat\Services;

use Mush\Chat\Entity\Tip;
use Mush\Chat\Enum\TipTypeEnum;
use Mush\Chat\Repository\TipRepositoryInterface;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Player\Entity\Player;

class TipService
{
    public function __construct(
        private TipRepositoryInterface $tipRepositoryInterface,
    ) {}

    public function createTipForPlayer(string $translationKey, string $type, Player $player): void
    {
        $tip = new Tip($player, $translationKey, $type);
        if ($player->isDead() || $this->tipRepositoryInterface->alreadyExist($tip)) {
            return;
        }
        $this->tipRepositoryInterface->save($tip);
    }

    public function createTipForDaedalus(string $translationKey, Daedalus $daedalus): void
    {
        foreach ($daedalus->getAlivePlayers() as $player) {
            $this->createTipForPlayer($translationKey, TipTypeEnum::GENERAL, $player);
        }
    }

    public function createTipForMush(string $translationKey, Daedalus $daedalus): void
    {
        foreach ($daedalus->getAlivePlayers()->getMushPlayer() as $player) {
            $this->createTipForPlayer($translationKey, TipTypeEnum::MUSH, $player);
        }
    }
}
