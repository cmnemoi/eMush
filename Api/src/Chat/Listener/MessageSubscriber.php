<?php

declare(strict_types=1);

namespace Mush\Chat\Listener;

use Mush\Chat\Entity\Dto\CreateMessage;
use Mush\Chat\Event\MessageEvent;
use Mush\Chat\Services\MessageServiceInterface;
use Mush\Daedalus\Service\GetHolidayForDaedalusService;
use Mush\Game\Enum\HolidayEnum;
use Mush\Game\Service\Random\D100RollServiceInterface;
use Mush\Game\Service\Random\GetRandomElementsFromArrayServiceInterface;
use Mush\Game\Service\Random\GetRandomIntegerServiceInterface;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\Entity\Player;
use Mush\RoomLog\Enum\LogDeclinationEnum;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class MessageSubscriber implements EventSubscriberInterface
{
    private const int GHOST_TALK_CHANCE = 5;

    public function __construct(
        private GetHolidayForDaedalusService $getHolidayForDaedalusService,
        private D100RollServiceInterface $d100Roll,
        private GetRandomElementsFromArrayServiceInterface $getRandomElementsFromArray,
        private GetRandomIntegerServiceInterface $getRandomInteger,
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

        if ($this->getHolidayForDaedalusService->execute($daedalus) === HolidayEnum::HALLOWEEN && !$eventMessage->isNeronMessage() && !$eventMessage->isAGhostMessage() && $this->d100Roll->isSuccessful(self::GHOST_TALK_CHANCE)) {
            $channel = $eventMessage->getChannel();
            $ghosts = $daedalus->getPlayers()->getPlayerDead()->filter(static fn (Player $ghost) => match (true) {
                $channel->isPublic() => true,
                $channel->isMushChannel() => $ghost->isMush(),
                default => $channel->isPlayerParticipant($ghost->getPlayerInfo()),
            });
            if ($ghosts->isEmpty()) {
                return;
            }

            $speaker = $this->getRandomElementsFromArray->execute($ghosts->toArray(), 1)->first();
            $version = $this->getRandomInteger->execute(0, LogDeclinationEnum::GHOST_TALK_VERSION_29);
            $message = $this->translationService->translate('ghost_talk', ['character' => $speaker->getName(), 'version' => $version], 'misc', $daedalus->getLanguage());

            $messageDto = new CreateMessage()
                ->setPlayerId($speaker->getId())
                ->setParent($eventMessage->getParent())
                ->setMessage($message)
                ->setChannel($channel);

            $this->messageService->createPlayerMessage($speaker, $messageDto, true);
        }
    }
}
