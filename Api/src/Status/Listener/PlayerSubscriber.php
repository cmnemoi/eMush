<?php

declare(strict_types=1);

namespace Mush\Status\Listener;

use Mush\Action\Enum\ActionEnum;
use Mush\Daedalus\Event\DaedalusEvent;
use Mush\Game\Enum\EventPriorityEnum;
use Mush\Game\Enum\TitleEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\Random\GetRandomIntegerServiceInterface;
use Mush\Player\Event\PlayerChangedPlaceEvent;
use Mush\Player\Event\PlayerEvent;
use Mush\Status\Entity\ChargeStatus;
use Mush\Status\Enum\PlaceStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Status\Service\StatusServiceInterface;
use Mush\User\Service\UserServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class PlayerSubscriber implements EventSubscriberInterface
{
    public const int MAXIMUM_ANONYMUSH_CYCLE_TO_REMOVE = 3;

    public function __construct(
        private StatusServiceInterface $statusService,
        private UserServiceInterface $userService,
        private GetRandomIntegerServiceInterface $getRandomIntegerService
    ) {}

    public static function getSubscribedEvents()
    {
        return [
            PlayerEvent::CONVERSION_PLAYER => [
                ['onConversionPlayer', EventPriorityEnum::NORMAL],
                ['handleTemporaryAnonymush', EventPriorityEnum::LOW],
            ],
            PlayerEvent::NEW_PLAYER => ['onNewPlayer', 100],
            PlayerEvent::DEATH_PLAYER => 'onPlayerDeath',
            PlayerChangedPlaceEvent::class => 'onPlayerChangedPlace',
            PlayerEvent::TITLE_ATTRIBUTED => 'onTitleAttributed',
        ];
    }

    public function onConversionPlayer(PlayerEvent $playerEvent): void
    {
        $player = $playerEvent->getPlayer();

        $this->statusService->createStatusFromName(PlayerStatusEnum::MUSH, $player, $playerEvent->getTags(), $playerEvent->getTime());
    }

    public function handleTemporaryAnonymush(PlayerEvent $playerEvent): void
    {
        $player = $playerEvent->getPlayer();

        if ($playerEvent->doesNotHaveAnyTag([DaedalusEvent::FULL_DAEDALUS, ActionEnum::EXCHANGE_BODY->toString()])) {
            /** @var ChargeStatus $status */
            $status = $this->statusService->createStatusFromName(PlayerStatusEnum::ANONYMUSH_TEMPORARY, $player, $playerEvent->getTags(), $playerEvent->getTime());
            $durationToRemove = $this->getRandomIntegerService->execute(0, self::MAXIMUM_ANONYMUSH_CYCLE_TO_REMOVE);
            $this->statusService->updateCharge($status, -$durationToRemove, $playerEvent->getTags(), $playerEvent->getTime());
        }
    }

    public function onNewPlayer(PlayerEvent $playerEvent): void
    {
        $player = $playerEvent->getPlayer();
        $characterConfig = $playerEvent->getCharacterConfig();
        $reasons = $playerEvent->getTags();
        $time = $playerEvent->getTime();

        if ($characterConfig === null) {
            throw new \LogicException('playerConfig should be provided');
        }
        $initStatuses = $characterConfig->getInitStatuses();

        foreach ($initStatuses as $statusConfig) {
            $this->statusService->createStatusFromConfig(
                $statusConfig,
                $player,
                $reasons,
                $time
            );
        }

        $this->createBeginnerStatusForPlayer($playerEvent);
    }

    public function onPlayerDeath(PlayerEvent $playerEvent): void
    {
        $playerEvent->addTag($playerEvent->getEventName());

        $this->handleBodyguardStatus($playerEvent);

        $this->statusService->removeAllStatuses($playerEvent->getPlayer(), $playerEvent->getTags(), $playerEvent->getTime());

        $this->removePariahStatus($playerEvent);
    }

    public function onPlayerChangedPlace(PlayerChangedPlaceEvent $event): void
    {
        $this->tryToResetAttemptDetachedStatus($event);

        $oldRoom = $event->getOldPlace();
        if ($oldRoom->isNotARoom()) {
            return;
        }

        if ($oldRoom->hasStatus(PlaceStatusEnum::CEASEFIRE->toString())) {
            $this->deleteCeasefireStatus($event);
        }

        $this->removeGuardianStatus($event);
        $this->removeLyingDownStatus($event);
        $this->removeFocusedStatus($event);

        if ($event->getPlace()->isNotARoom()) {
            return;
        }

        $player = $event->getPlayer();
        if ($player->hasStatus(PlayerStatusEnum::PREVIOUS_ROOM)) {
            $this->updatePreviousRoomStatus($event);
        } else {
            $this->createPreviousRoomStatus($event);
        }
    }

    public function onTitleAttributed(PlayerEvent $playerEvent): void
    {
        $player = $playerEvent->getPlayer();
        $title = $playerEvent->getTitle();

        $this->statusService->createStatusFromName(
            statusName: TitleEnum::getHasGainedTitleStatusName($title),
            holder: $player,
            tags: $playerEvent->getTags(),
            time: $playerEvent->getTime(),
        );
    }

    private function deleteCeasefireStatus(PlayerChangedPlaceEvent $event): void
    {
        $oldPlace = $event->getOldPlace();
        $player = $event->getPlayer();

        $ceasefireStatus = $oldPlace->getStatusByNameOrThrow(PlaceStatusEnum::CEASEFIRE->toString());
        if ($ceasefireStatus->getTargetOrThrow()->notEquals($player)) {
            return;
        }

        $this->statusService->removeStatus(
            statusName: $ceasefireStatus->getName(),
            holder: $ceasefireStatus->getOwner(),
            tags: $event->getTags(),
            time: $event->getTime(),
            visibility: VisibilityEnum::PUBLIC,
        );
    }

    private function createPreviousRoomStatus(PlayerChangedPlaceEvent $event): void
    {
        $this->statusService->createStatusFromName(
            statusName: PlayerStatusEnum::PREVIOUS_ROOM,
            holder: $event->getPlayer(),
            tags: $event->getTags(),
            time: $event->getTime(),
            target: $event->getOldPlace(),
        );
    }

    private function updatePreviousRoomStatus(PlayerChangedPlaceEvent $event): void
    {
        $this->statusService->updateStatusTarget(
            status: $event->getPlayer()->getStatusByNameOrThrow(PlayerStatusEnum::PREVIOUS_ROOM),
            target: $event->getOldPlace(),
        );
    }

    private function tryToResetAttemptDetachedStatus(PlayerChangedPlaceEvent $event): void
    {
        $players = $event->getPlace()->getAlivePlayers();

        // If the player is alone in the new room, do nothing
        if ($players->count() < 2) {
            return;
        }

        $detachedPlayers = $players->filter(static fn ($player) => $player->hasStatus(PlayerStatusEnum::ATTEMPT_DETACHED));

        foreach ($detachedPlayers as $detachedPlayer) {
            $detachedPlayer
                ->getChargeStatusByNameOrThrow(PlayerStatusEnum::ATTEMPT_DETACHED)
                ->setCharge(0);
        }
    }

    private function removeGuardianStatus(PlayerChangedPlaceEvent $event): void
    {
        $this->statusService->removeStatus(
            statusName: PlayerStatusEnum::GUARDIAN,
            holder: $event->getPlayer(),
            tags: $event->getTags(),
            time: $event->getTime(),
        );
    }

    private function removeLyingDownStatus(PlayerChangedPlaceEvent $event): void
    {
        $this->statusService->removeStatus(
            statusName: PlayerStatusEnum::LYING_DOWN,
            holder: $event->getPlayer(),
            tags: $event->getTags(),
            time: $event->getTime(),
        );
    }

    private function removeFocusedStatus(PlayerChangedPlaceEvent $event): void
    {
        $this->statusService->removeStatus(
            statusName: PlayerStatusEnum::FOCUSED,
            holder: $event->getPlayer(),
            tags: $event->getTags(),
            time: $event->getTime(),
        );
    }

    private function removePariahStatus(PlayerEvent $playerEvent): void
    {
        $deadPlayer = $playerEvent->getPlayer();
        $daedalus = $deadPlayer->getDaedalus();

        if ($daedalus->hasAPariah() === false) {
            return;
        }

        $currentPariah = $daedalus->getCurrentPariah();
        if ($currentPariah->getStatusByNameOrThrow(PlayerStatusEnum::PARIAH)->getTargetOrThrow()->equals($deadPlayer)) {
            $this->statusService->removeStatus(
                statusName: PlayerStatusEnum::PARIAH,
                holder: $currentPariah,
                tags: $playerEvent->getTags(),
                time: $playerEvent->getTime(),
            );
        }
    }

    private function createBeginnerStatusForPlayer(PlayerEvent $event): void
    {
        $user = $event->getPlayer()->getUser();

        if ($this->userService->isABeginner($user)) {
            $this->statusService->createStatusFromName(
                statusName: PlayerStatusEnum::BEGINNER,
                holder: $event->getPlayer(),
                tags: $event->getTags(),
                time: $event->getTime(),
            );
        }
    }

    private function handleBodyguardStatus(PlayerEvent $event): void
    {
        $player = $event->getPlayer();
        if ($player->hasStatus(PlayerStatusEnum::BODYGUARD_USER)) {
            $status = $player->getStatusByNameOrThrow(PlayerStatusEnum::BODYGUARD_USER);
            $this->statusService->removeStatus(PlayerStatusEnum::BODYGUARD_VIP, $status->getTargetOrThrow(), $event->getTags(), $event->getTime());
        }

        if ($player->hasStatus(PlayerStatusEnum::BODYGUARD_VIP)) {
            $status = $player->getStatusByNameOrThrow(PlayerStatusEnum::BODYGUARD_VIP);
            $this->statusService->removeStatus(PlayerStatusEnum::BODYGUARD_USER, $status->getTargetOrThrow(), $event->getTags(), $event->getTime());
        }
    }
}
