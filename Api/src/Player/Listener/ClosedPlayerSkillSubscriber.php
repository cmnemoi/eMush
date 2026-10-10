<?php

declare(strict_types=1);

namespace Mush\Player\Listener;

use Mush\Player\Repository\ClosedPlayerRepositoryInterface;
use Mush\Skill\Event\SkillCreatedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final readonly class ClosedPlayerSkillSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private ClosedPlayerRepositoryInterface $closedPlayerRepository,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            SkillCreatedEvent::class => 'onSkillCreated',
        ];
    }

    public function onSkillCreated(SkillCreatedEvent $event): void
    {
        $closedPlayer = $event->skillPlayer()->getPlayerInfo()->getClosedPlayer();
        $closedPlayer->recordSkill($event->skill()->getName());

        $this->closedPlayerRepository->save($closedPlayer);
    }
}
