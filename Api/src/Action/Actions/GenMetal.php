<?php

declare(strict_types=1);

namespace Mush\Action\Actions;

use Mush\Action\Entity\ActionResult\ActionResult;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Enum\ActionImpossibleCauseEnum;
use Mush\Action\Service\ActionServiceInterface;
use Mush\Action\Validator\ClassConstraint;
use Mush\Action\Validator\HasGenMetalForCurrentStorage;
use Mush\Action\Validator\HasSkill;
use Mush\Action\Validator\PlaceName;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Enum\GameRationEnum;
use Mush\Equipment\Enum\ItemEnum;
use Mush\Equipment\Service\GameEquipmentServiceInterface;
use Mush\Game\Entity\Collection\ProbaCollection;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Place\Enum\RoomEnum;
use Mush\RoomLog\Entity\LogParameterInterface;
use Mush\Skill\Enum\SkillEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class GenMetal extends AttemptAction
{
    private const array ITEM_TABLE = [
        ItemEnum::METAL_SCRAPS => 4,
        ItemEnum::PLASTIC_SCRAPS => 3,
        GameRationEnum::STANDARD_RATION => 1,
        ItemEnum::FUEL_CAPSULE => 1,
        ItemEnum::OXYGEN_CAPSULE => 1,
    ];
    protected ActionEnum $name = ActionEnum::GEN_METAL;

    public function __construct(
        EventServiceInterface $eventService,
        ActionServiceInterface $actionService,
        ValidatorInterface $validator,
        RandomServiceInterface $randomService,
        private GameEquipmentServiceInterface $gameEquipmentService,
        private StatusServiceInterface $statusService,
    ) {
        parent::__construct($eventService, $actionService, $validator, $randomService);
    }

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addConstraint(new HasSkill([
            'skill' => SkillEnum::SCRAPPER,
            'groups' => [ClassConstraint::VISIBILITY],
        ]));
        $metadata->addConstraints([
            new PlaceName([
                'places' => RoomEnum::getStorages(),
                'groups' => [ClassConstraint::VISIBILITY],
            ]),
            new HasGenMetalForCurrentStorage([
                'groups' => [ClassConstraint::EXECUTE],
                'message' => ActionImpossibleCauseEnum::DAILY_LIMIT,
            ]),
        ]);
    }

    public function support(?LogParameterInterface $target, array $parameters): bool
    {
        return $target === null;
    }

    public static function genMetalStatusForStorage(string $roomName): string
    {
        return match ($roomName) {
            RoomEnum::FRONT_STORAGE => PlayerStatusEnum::HAS_GEN_METAL_FRONT_STORAGE,
            RoomEnum::CENTER_ALPHA_STORAGE => PlayerStatusEnum::HAS_GEN_METAL_CENTER_ALPHA_STORAGE,
            RoomEnum::REAR_ALPHA_STORAGE => PlayerStatusEnum::HAS_GEN_METAL_REAR_ALPHA_STORAGE,
            RoomEnum::CENTER_BRAVO_STORAGE => PlayerStatusEnum::HAS_GEN_METAL_CENTER_BRAVO_STORAGE,
            RoomEnum::REAR_BRAVO_STORAGE => PlayerStatusEnum::HAS_GEN_METAL_REAR_BRAVO_STORAGE,
            default => throw new \LogicException("No gen metal status for room: {$roomName}"),
        };
    }

    protected function applyEffect(ActionResult $result): void
    {
        $this->createHasGeneratedMetalStatus();

        if ($result->isASuccess()) {
            $this->createRandomItem();
        }
    }

    private function createRandomItem(): GameEquipment
    {
        return $this->gameEquipmentService->createGameEquipmentFromName(
            equipmentName: $this->randomItemName(),
            equipmentHolder: $this->player,
            reasons: $this->getTags(),
            time: new \DateTime(),
            visibility: VisibilityEnum::PUBLIC,
            author: $this->player,
        );
    }

    private function randomItemName(): string
    {
        return (string) $this->randomService->getSingleRandomElementFromProbaCollection(new ProbaCollection(self::ITEM_TABLE));
    }

    private function createHasGeneratedMetalStatus(): void
    {
        $this->statusService->createStatusFromName(
            statusName: self::genMetalStatusForStorage($this->player->getPlace()->getName()),
            holder: $this->player,
            tags: $this->getTags(),
            time: new \DateTime(),
        );
    }
}
