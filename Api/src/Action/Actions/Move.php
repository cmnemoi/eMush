<?php

declare(strict_types=1);

namespace Mush\Action\Actions;

use Mush\Action\Entity\ActionResult\ActionResult;
use Mush\Action\Entity\ActionResult\Success;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Enum\ActionImpossibleCauseEnum;
use Mush\Action\Service\ActionServiceInterface;
use Mush\Action\Validator\CanLeaveRoomSafely;
use Mush\Action\Validator\Guardian;
use Mush\Action\Validator\PlaceType;
use Mush\Action\Validator\Reach;
use Mush\Equipment\Entity\Door;
use Mush\Equipment\Enum\ReachEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Event\VariableEventInterface;
use Mush\Game\Service\EventServiceInterface;
use Mush\Place\Entity\Place;
use Mush\Player\Enum\PlayerVariableEnum;
use Mush\Player\Event\PlayerVariableEvent;
use Mush\Player\Service\PlayerServiceInterface;
use Mush\RoomLog\Entity\LogParameterInterface;
use Mush\RoomLog\Enum\LogEnum;
use Mush\RoomLog\Service\RoomLogServiceInterface;
use Mush\Status\Enum\DaedalusStatusEnum;
use Mush\Status\Enum\StatusEnum;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class Move extends AbstractAction
{
    public const int FIRE_DMG = 2;
    protected ActionEnum $name = ActionEnum::MOVE;

    public function __construct(
        EventServiceInterface $eventService,
        ActionServiceInterface $actionService,
        ValidatorInterface $validator,
        private PlayerServiceInterface $playerService,
        private RoomLogServiceInterface $roomLogService,
    ) {
        parent::__construct($eventService, $actionService, $validator);
    }

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addConstraint(new Reach(['reach' => ReachEnum::ROOM, 'groups' => ['visibility']]));
        $metadata->addConstraint(new PlaceType(['groups' => ['visibility'], 'type' => 'room']));
        $metadata->addConstraint(new Guardian(['groups' => ['execute'], 'message' => ActionImpossibleCauseEnum::CANNOT_GO_TO_THIS_ROOM_BECAUSE_GUARDIAN]));
        $metadata->addConstraint(new CanLeaveRoomSafely(['groups' => ['execute'], 'threshold' => self::FIRE_DMG, 'message' => ActionImpossibleCauseEnum::ROOM_ON_FIRE_LOW_HEALTH]));
    }

    public function support(?LogParameterInterface $target, array $parameters): bool
    {
        return $target instanceof Door;
    }

    public function getTags(): array
    {
        $tags = parent::getTags();

        $daedalus = $this->player->getDaedalus();
        if ($daedalus->hasStatus(DaedalusStatusEnum::NO_GRAVITY) || $daedalus->hasStatus(DaedalusStatusEnum::NO_GRAVITY_REPAIRED)) {
            $tags[] = DaedalusStatusEnum::NO_GRAVITY;
        }

        return $tags;
    }

    protected function checkResult(): ActionResult
    {
        return new Success();
    }

    protected function applyEffect(ActionResult $result): void
    {
        $oldRoom = $this->player->getPlace();

        $this->playerService->changePlace($this->player, $this->room());
        $this->handleFireDamage($oldRoom);
    }

    protected function handleFireDamage(Place $oldRoom): void
    {
        if ($oldRoom->hasStatus(StatusEnum::FIRE) === false) {
            return;
        }

        $player = $this->player;
        $tags = $this->getTags();
        $tags[] = StatusEnum::FIRE;

        $event = new PlayerVariableEvent(
            $player,
            PlayerVariableEnum::HEALTH_POINT,
            -self::FIRE_DMG,
            $tags,
            new \DateTime()
        );

        $this->eventService->callEvent($event, VariableEventInterface::CHANGE_VARIABLE);

        $this->roomLogService->createLog(
            LogEnum::FIRE_LEAVING_ROOM_DAMAGE,
            $player->getPlace(),
            VisibilityEnum::PRIVATE,
            'event_log',
            $player
        );
    }

    private function room(): Place
    {
        return $this->door()->getOtherRoom($this->player->getPlace());
    }

    private function door(): Door
    {
        return $this->target instanceof Door ? $this->target : throw new \LogicException('Target is not a door');
    }
}
