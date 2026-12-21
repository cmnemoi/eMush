<?php

declare(strict_types=1);

namespace Mush\Action\Actions;

use Mush\Action\Entity\ActionResult\ActionResult;
use Mush\Action\Entity\ActionResult\Success;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Enum\ActionImpossibleCauseEnum;
use Mush\Action\Service\ActionServiceInterface;
use Mush\Action\Validator\ClassConstraint;
use Mush\Action\Validator\HasStatus;
use Mush\Action\Validator\PlaceName;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\GameDrugEnum;
use Mush\Equipment\Listener\PlaceInitSubscriber;
use Mush\Equipment\Service\DeleteEquipmentServiceInterface;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Place\Entity\Place;
use Mush\Place\Enum\RoomEnum;
use Mush\RoomLog\Entity\LogParameterInterface;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class Dispense extends AbstractAction
{
    protected ActionEnum $name = ActionEnum::DISPENSE;

    protected RandomServiceInterface $randomService;
    protected GameEquipmentServiceInterface $gameEquipmentService;

    public function __construct(
        EventServiceInterface $eventService,
        ActionServiceInterface $actionService,
        ValidatorInterface $validator,
        RandomServiceInterface $randomService,
        GameEquipmentServiceInterface $gameEquipmentService,
        private DeleteEquipmentServiceInterface $deleteEquipmentService,
        private StatusServiceInterface $statusService,
    ) {
        parent::__construct(
            $eventService,
            $actionService,
            $validator
        );

        $this->randomService = $randomService;
        $this->gameEquipmentService = $gameEquipmentService;
    }

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addConstraint(new PlaceName([
            'places' => [RoomEnum::DISTILLER_INSIDE],
            'target' => true,
            'groups' => [ClassConstraint::VISIBILITY],
        ]));
        $metadata->addConstraint(new HasStatus([
            'status' => PlayerStatusEnum::FOCUSED,
            'target' => HasStatus::PLAYER,
            'statusTargetName' => EquipmentEnum::NARCOTIC_DISTILLER,
            'groups' => [ClassConstraint::VISIBILITY],
        ]));
        $metadata->addConstraint(new HasStatus([
            'status' => EquipmentStatusEnum::ELECTRIC_CHARGES,
            'target' => HasStatus::TERMINAL,
            'charge' => HasStatus::MIN_CHARGE,
            'groups' => [ClassConstraint::EXECUTE],
            'message' => ActionImpossibleCauseEnum::DAILY_LIMIT,
        ]));
        $metadata->addConstraint(new HasStatus([
            'status' => EquipmentStatusEnum::BROKEN,
            'target' => HasStatus::TERMINAL,
            'contain' => false,
            'groups' => [ClassConstraint::EXECUTE],
            'message' => ActionImpossibleCauseEnum::BROKEN_EQUIPMENT,
        ]));
    }

    public function support(?LogParameterInterface $target, array $parameters): bool
    {
        return $target instanceof GameEquipment;
    }

    public function doesProviderNeedToBeReached(): bool
    {
        return false;
    }

    protected function checkResult(): ActionResult
    {
        return new Success();
    }

    protected function applyEffect(ActionResult $result): void
    {
        /** @var GameEquipment $item */
        $item = $result->getTarget();
        $distillerPlace = $this->player->getDaedalus()->getPlaceByNameOrThrow(RoomEnum::DISTILLER_INSIDE);

        $this->moveItem($item);
        $this->emptyInside($distillerPlace);
        $this->refresh($distillerPlace);
        $this->reduceCharge();
    }

    private function moveItem(GameEquipment $item): void
    {
        $this->gameEquipmentService->moveEquipmentTo(
            $item,
            $this->player->getPlace(),
            VisibilityEnum::PUBLIC,
            $this->getTags(),
            new \DateTime(),
            $this->player
        );
    }

    private function emptyInside(Place $place): void
    {
        foreach ($place->getItems() as $item) {
            $this->deleteEquipmentService->execute(
                $item,
                tags: $this->getTags(),
                time: new \DateTime()
            );
        }
    }

    private function refresh(Place $place): void
    {
        $drugs = $this->randomService->getRandomElements(GameDrugEnum::getAll(), PlaceInitSubscriber::DISTILLER_MEDICATION);

        foreach ($drugs as $item) {
            $this->gameEquipmentService->createGameEquipmentFromName(
                $item,
                $place,
                reasons: $this->getTags(),
                time: new \DateTime()
            );
        }
    }

    private function reduceCharge(): void
    {
        /** @var GameEquipment $terminal */
        $terminal = $this->player->getFocusedTerminal();
        $this->statusService->updateCharge(
            $terminal->getChargeStatusByNameOrThrow(EquipmentStatusEnum::ELECTRIC_CHARGES),
            -1,
            $this->getTags(),
            new \DateTime(),
        );
    }
}
