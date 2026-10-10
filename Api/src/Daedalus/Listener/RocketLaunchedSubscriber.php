<?php

declare(strict_types=1);

namespace Mush\Daedalus\Listener;

use Mush\Action\Enum\ActionEnum;
use Mush\Action\Event\ActionEvent;
use Mush\Daedalus\Repository\DaedalusRepositoryInterface;
use Mush\Equipment\Entity\GameItem;
use Mush\Equipment\Enum\ItemEnum;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final readonly class RocketLaunchedSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private DaedalusRepositoryInterface $daedalusRepository,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            ActionEvent::RESULT_ACTION => 'onResultAction',
        ];
    }

    public function onResultAction(ActionEvent $event): void
    {
        if (!$this->isRocketLauncherShot($event)) {
            return;
        }

        $daedalus = $event->getDaedalus();
        $daedalus->getDaedalusInfo()->getDaedalusStatistics()->incrementRocketLaunched();

        $this->daedalusRepository->save($daedalus);
    }

    private function isRocketLauncherShot(ActionEvent $event): bool
    {
        $actionProvider = $event->getActionProvider();

        return $event->isIn([ActionEnum::SHOOT, ActionEnum::SHOOT_EQUIPMENT])
            && $actionProvider instanceof GameItem
            && $actionProvider->getName() === ItemEnum::ROCKET_LAUNCHER;
    }
}
