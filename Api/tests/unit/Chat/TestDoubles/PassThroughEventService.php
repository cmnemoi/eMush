<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Chat\TestDoubles;

use Mush\Game\Entity\Collection\EventChain;
use Mush\Game\Event\AbstractGameEvent;
use Mush\Game\Service\EventServiceInterface;

final class PassThroughEventService implements EventServiceInterface
{
    public function callEvent(AbstractGameEvent $event, string $name, ?AbstractGameEvent $caller = null): EventChain
    {
        return new EventChain([$event]);
    }

    public function computeEventModifications(AbstractGameEvent $event, string $name): ?AbstractGameEvent
    {
        return $event;
    }

    public function computeExplorationEventModifications(AbstractGameEvent $event, string $name): ?AbstractGameEvent
    {
        return $event;
    }

    public function eventCancelReason(AbstractGameEvent $event, string $name): ?string
    {
        return null;
    }
}
