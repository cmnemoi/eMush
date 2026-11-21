<?php

declare(strict_types=1);

namespace Mush\Status\Listener;

use Mush\Player\Entity\Player;
use Mush\Player\Service\ChangePlayerVariableMaximumServiceInterface;
use Mush\Skill\Enum\SkillEnum;
use Mush\Skill\Event\SkillCreatedEvent;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class SkillEventSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private ChangePlayerVariableMaximumServiceInterface $changePlayerVariableMaximum,
        private StatusServiceInterface $statusService,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            SkillCreatedEvent::class => 'onSkillCreated',
        ];
    }

    public function onSkillCreated(SkillCreatedEvent $event): void
    {
        // handle removal of temporary anonymush status
        $skill = $event->skill();
        if ($skill->getName() === SkillEnum::ANONYMUSH) {
            $player = $skill->getPlayer();
            // select the player who take the skill in priority
            $target = $player->hasStatus(PlayerStatusEnum::ANONYMUSH_TEMPORARY)
                ? $player
                : $player->getDaedalus()->getAlivePlayers()->getAllWithStatus(PlayerStatusEnum::ANONYMUSH_TEMPORARY)->first();

            if ($target instanceof Player) {
                $this->statusService->removeStatus(PlayerStatusEnum::ANONYMUSH_TEMPORARY, $target, $event->getTags(), $event->getTime());
            }
        }
    }
}
