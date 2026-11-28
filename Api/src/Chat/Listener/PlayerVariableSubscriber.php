<?php

declare(strict_types=1);

namespace Mush\Chat\Listener;

use Mush\Chat\Enum\TipEnum;
use Mush\Chat\Enum\TipTypeEnum;
use Mush\Chat\Services\TipService;
use Mush\Game\Enum\EventPriorityEnum;
use Mush\Game\Event\VariableEventInterface;
use Mush\Player\Enum\PlayerVariableEnum;
use Mush\Player\Event\PlayerVariableEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class PlayerVariableSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private TipService $tipService,
    ) {}

    public static function getSubscribedEvents()
    {
        return [
            VariableEventInterface::CHANGE_VARIABLE => ['onChangeVariable', EventPriorityEnum::LOWEST],
        ];
    }

    public function onChangeVariable(VariableEventInterface $playerEvent): void
    {
        if (!$playerEvent instanceof PlayerVariableEvent || $playerEvent->getVariableName() !== PlayerVariableEnum::HEALTH_POINT) {
            return;
        }

        if ($playerEvent->getVariable()->getValue() < 8) {
            $this->tipService->createTipForPlayer(TipEnum::LOW_HEALTH, TipTypeEnum::GENERAL, $playerEvent->getPlayer());
        }
    }
}
