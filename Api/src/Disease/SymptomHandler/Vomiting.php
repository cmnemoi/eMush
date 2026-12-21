<?php

declare(strict_types=1);

namespace Mush\Disease\SymptomHandler;

use Mush\Disease\Enum\SymptomEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Player\Entity\Player;
use Mush\RoomLog\Service\RoomLogServiceInterface;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Status\Service\StatusServiceInterface;

class Vomiting extends AbstractSymptomHandler
{
    protected string $name = SymptomEnum::VOMITING;

    private StatusServiceInterface $statusService;

    public function __construct(
        StatusServiceInterface $statusService,
        private RandomServiceInterface $randomService,
        private RoomLogServiceInterface $roomLogService,
    ) {
        $this->statusService = $statusService;
    }

    public function applyEffects(
        Player $player,
        int $priority,
        array $tags,
        \DateTime $time
    ): void {
        $playersNotDirty = $player->getPlace()->getAlivePlayersExcept($player)->getAllWithoutStatus(PlayerStatusEnum::DIRTY);
        $parameters = [$player->getLogKey() => $player->getLogName(), 'target_' . $player->getLogKey() => 'null'];

        if ($playersNotDirty->isEmpty() === false) {
            $target = $this->randomService->getRandomPlayer($playersNotDirty);
            $parameters['target_' . $player->getLogKey()] = $target->getLogName();

            $this->statusService->createStatusFromName(
                PlayerStatusEnum::DIRTY,
                $target,
                $tags,
                $time
            );
        }

        $this->statusService->createStatusFromName(
            PlayerStatusEnum::DIRTY,
            $player,
            $tags,
            $time
        );

        $this->roomLogService->createLog(
            $this->name,
            $player->getPlace(),
            VisibilityEnum::PUBLIC,
            'event_log',
            parameters: $parameters,
            dateTime: $time
        );
    }
}
