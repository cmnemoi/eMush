<?php

declare(strict_types=1);

namespace Mush\Chat\Listener;

use Mush\Chat\Entity\Dto\CreateMessage;
use Mush\Chat\Event\MessageEvent;
use Mush\Chat\Services\MessageServiceInterface;
use Mush\Daedalus\Service\GetHolidayForDaedalusService;
use Mush\Game\Enum\HolidayEnum;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\RoomLog\Enum\LogDeclinationEnum;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class MessageSubscriber implements EventSubscriberInterface
{
    private const int GHOST_TALK_CHANCE = 5;

    public function __construct(
        private GetHolidayForDaedalusService $getHolidayForDaedalusService,
        private RandomServiceInterface $randomService,
        private MessageServiceInterface $messageService,
        private TranslationServiceInterface $translationService,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            MessageEvent::NEW_MESSAGE => 'onNewMessage',
        ];
    }

    public function onNewMessage(MessageEvent $event): void
    {
        $daedalus = $event->getMessage()->getChannel()->getDaedalusInfo()->getDaedalus();
        $eventMessage = $event->getMessage();
        if (!$daedalus) {
            return;
        }

        if ($this->getHolidayForDaedalusService->execute($daedalus) === HolidayEnum::HALLOWEEN && !$eventMessage->isNeronMessage() && !$eventMessage->isAGhostMessage() && $this->randomService->isSuccessful(self::GHOST_TALK_CHANCE)) {
            $ghosts = $daedalus->getPlayers()->getPlayerDead();
            if ($ghosts->isEmpty()) {
                return;
            }

            $speaker = $this->randomService->getRandomPlayer($ghosts);
            $version = $this->randomService->random(0, LogDeclinationEnum::GHOST_TALK_VERSION_29);
            $message = $this->translationService->translate('ghost_talk', ['character' => $speaker->getName(), 'version' => $version], 'misc', $daedalus->getLanguage());

            $messageDto = new CreateMessage()
                ->setPlayerId($speaker->getId())
                ->setParent($eventMessage->getParent())
                ->setMessage($message)
                ->setChannel($eventMessage->getChannel());

            $this->messageService->createPlayerMessage($speaker, $messageDto, true);
        }
    }
}
