<?php

declare(strict_types=1);

namespace Mush\Action\Actions;

use Mush\Action\Entity\ActionResult\ActionResult;
use Mush\Action\Entity\ActionResult\Success;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Enum\ActionImpossibleCauseEnum;
use Mush\Action\Service\ActionServiceInterface;
use Mush\Action\Validator\ClassConstraint;
use Mush\Action\Validator\HasSkill;
use Mush\Action\Validator\HasStatus;
use Mush\Action\Validator\PlaceType;
use Mush\Game\Service\EventServiceInterface;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Place\Entity\Place;
use Mush\RoomLog\Entity\LogParameterInterface;
use Mush\Skill\Enum\SkillEnum;
use Mush\Status\Enum\PlaceStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Status\Enum\StatusEnum;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class SpreadFire extends AbstractAction
{
    protected ActionEnum $name = ActionEnum::SPREAD_FIRE;

    protected StatusServiceInterface $statusService;

    public function __construct(
        EventServiceInterface $eventService,
        ActionServiceInterface $actionService,
        ValidatorInterface $validator,
        StatusServiceInterface $statusService,
        private RandomServiceInterface $randomService,
    ) {
        parent::__construct($eventService, $actionService, $validator);

        $this->statusService = $statusService;
    }

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addConstraint(new HasSkill([
            'skill' => SkillEnum::PYROMANIAC,
            'groups' => [ClassConstraint::VISIBILITY],
        ]));
        $metadata->addConstraint(new HasStatus(['status' => PlayerStatusEnum::MUSH, 'target' => HasStatus::PLAYER, 'groups' => ['visibility']]));
        $metadata->addConstraint(new PlaceType(['groups' => ['execute'], 'type' => 'room', 'message' => ActionImpossibleCauseEnum::NOT_A_ROOM]));
        $metadata->addConstraint(new HasStatus(['status' => StatusEnum::FIRE, 'target' => HasStatus::PLAYER_ROOM, 'contain' => false, 'groups' => ['execute'], 'message' => ActionImpossibleCauseEnum::ROOM_ON_FIRE]));
        $metadata->addConstraint(new HasStatus(['status' => PlaceStatusEnum::SELECTED_FOR_FIRE->toString(), 'target' => HasStatus::PLAYER_ROOM, 'contain' => false, 'groups' => ['execute'], 'message' => ActionImpossibleCauseEnum::ROOM_SELECTED_FOR_FIRE]));
    }

    public function support(?LogParameterInterface $target, array $parameters): bool
    {
        return $target === null;
    }

    protected function checkResult(): ActionResult
    {
        return new Success();
    }

    protected function applyEffect(ActionResult $result): void
    {
        $this->statusService->createStatusFromName(
            PlaceStatusEnum::SELECTED_FOR_FIRE->toString(),
            $this->player->getPlace(),
            $this->getActionConfig()->getActionTags(),
            new \DateTime(),
        );

        $this->spreadToAnotherRoom($this->player->getPlace()); // we cheat a bit allow the fire to spread
    }

    private function spreadToAnotherRoom(Place $origin): void
    {
        $propagationRate = $origin->getDaedalus()->getGameConfig()->getDifficultyConfig()->getPropagatingFireRate();
        if ($this->randomService->isSuccessful($propagationRate)) {
            $adjacentRooms = $origin->getAdjacentRoomsAsPlaceCollection()
                ->getAllInsideDaedalus()
                ->getAllWithoutStatus(PlaceStatusEnum::SELECTED_FOR_FIRE->toString())
                ->getAllWithoutStatus(StatusEnum::FIRE);

            if ($adjacentRooms->isEmpty()) {
                return;
            }
            $target = $this->randomService->getRandomElement($adjacentRooms->toArray());

            $this->statusService->createStatusFromName(
                PlaceStatusEnum::SELECTED_FOR_FIRE->toString(),
                $target,
                $this->getActionConfig()->getActionTags(),
                new \DateTime(),
            );
        }
    }
}
