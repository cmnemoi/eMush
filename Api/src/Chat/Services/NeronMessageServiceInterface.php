<?php

declare(strict_types=1);

namespace Mush\Chat\Services;

use Mush\Chat\Entity\Message;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Player\Entity\Player;

interface NeronMessageServiceInterface
{
    public function createNeronMessage(string $messageKey, Daedalus $daedalus, array $parameters, \DateTime $dateTime, ?Message $parent = null, bool $isModerationMessage = false): Message;

    public function createPlayerDeathMessage(Player $player, string $cause, \DateTime $time): void;

    public function createBrokenEquipmentMessage(GameEquipment $equipment, string $visibility, \DateTime $time, array $eventTags = []): void;

    public function createNewFireMessage(Daedalus $daedalus, \DateTime $time, array $eventTags = []): void;

    public function getMessageNeronCycleFailures(Daedalus $daedalus, \DateTime $time, array $eventTags = []): Message;

    public function createTitleAttributionMessage(Player $player, string $title, \DateTime $time): void;

    public function createPlantDiseaseMessage(Daedalus $daedalus, \DateTime $time, array $eventTags = []): void;
}
