<?php

declare(strict_types=1);

namespace Mush\Status\Listener;

use Mush\Daedalus\Event\DaedalusCycleEvent;
use Mush\Game\Enum\EventPriorityEnum;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Lock\LockFactory;

class DaedalusCycleSubscriber implements EventSubscriberInterface
{
    private LockFactory $lockFactory;

    public function __construct(
        LockFactory $lockFactory,
        private StatusServiceInterface $statusService,
    ) {
        $this->lockFactory = $lockFactory;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            DaedalusCycleEvent::DAEDALUS_NEW_CYCLE => ['onNewCycle', EventPriorityEnum::HIGH],
        ];
    }

    public function onNewCycle(DaedalusCycleEvent $event): void
    {
        $lock = $this->lockFactory->createLock('daedalus_cycle');
        $lock->acquire(true);

        try {
            $this->handleStatusesNewCycle($event);
        } finally {
            $lock->release();
        }
    }

    private function handleStatusesNewCycle(DaedalusCycleEvent $event): void
    {
        $this->statusService->handleStatusCycle($event->getDaedalus(), $event->getTags(), $event->getTime());
    }
}
