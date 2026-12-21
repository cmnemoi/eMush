<?php

declare(strict_types=1);

namespace Mush\Disease\Service;

use Mush\Daedalus\Entity\Daedalus;
use Mush\Disease\Entity\Config\DiseaseCauseConfig;
use Mush\Disease\Entity\PlayerDisease;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Game\Entity\Collection\ProbaCollection;
use Mush\Player\Entity\Player;

interface DiseaseCauseServiceInterface
{
    public function handleSpoiledFood(Player $player, GameEquipment $gameEquipment): void;

    public function handleConsumable(Player $player, GameEquipment $gameEquipment): void;

    public function findCauseConfigByDaedalus(string $causeName, Daedalus $daedalus): DiseaseCauseConfig;

    public function getAvailableDiseasesForCause(string $cause, Player $player): ProbaCollection;

    public function handleDiseaseForCause(string $cause, Player $player, int $delayMin = 0, int $delayLength = 0, \DateTime $time = new \DateTime()): PlayerDisease;

    public function giveAnyDisease(Player $player, int $delayMin = 0, int $delayLength = 0): PlayerDisease;
}
