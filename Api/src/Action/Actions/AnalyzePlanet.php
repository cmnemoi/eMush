<?php

declare(strict_types=1);

namespace Mush\Action\Actions;

use Mush\Action\Entity\ActionResult\ActionResult;
use Mush\Action\Entity\ActionResult\Fail;
use Mush\Action\Entity\ActionResult\Success;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Enum\ActionImpossibleCauseEnum;
use Mush\Action\Service\ActionServiceInterface;
use Mush\Action\Validator\AllPlanetSectorsRevealed;
use Mush\Action\Validator\HasEquipment;
use Mush\Action\Validator\HasStatus;
use Mush\Action\Validator\Reach;
use Mush\Daedalus\Enum\NeronCpuPriorityEnum;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\Equipment\Enum\ReachEnum;
use Mush\Exploration\Entity\Planet;
use Mush\Exploration\Service\PlanetServiceInterface;
use Mush\Game\Service\EventServiceInterface;
use Mush\Game\Service\RandomServiceInterface;
use Mush\RoomLog\Entity\LogParameterInterface;
use Mush\Status\Enum\DaedalusStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class AnalyzePlanet extends AbstractAction
{
    protected ActionEnum $name = ActionEnum::ANALYZE_PLANET;
    private PlanetServiceInterface $planetService;

    public function __construct(
        EventServiceInterface $eventService,
        ActionServiceInterface $actionService,
        ValidatorInterface $validator,
        PlanetServiceInterface $planetService,
        private RandomServiceInterface $randomService,
    ) {
        parent::__construct($eventService, $actionService, $validator);
        $this->planetService = $planetService;
    }

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addConstraint(new Reach(['reach' => ReachEnum::ROOM, 'groups' => ['visibility']]));
        $metadata->addConstraint(new HasStatus([
            'status' => PlayerStatusEnum::FOCUSED,
            'target' => HasStatus::PLAYER,
            'statusTargetName' => EquipmentEnum::ASTRO_TERMINAL,
            'groups' => ['visibility'],
        ]));
        $metadata->addConstraint(new HasStatus([
            'status' => DaedalusStatusEnum::PLANET_IMPOSSIBLE_TO_SCAN,
            'target' => HasStatus::DAEDALUS,
            'contain' => false,
            'groups' => ['execute'],
            'message' => ActionImpossibleCauseEnum::PLANET_IMPOSSIBLE_TO_SCAN,
        ]));
        $metadata->addConstraint(new AllPlanetSectorsRevealed(['groups' => ['visibility']]));
        $metadata->addConstraint(new HasStatus([
            'status' => PlayerStatusEnum::DIRTY,
            'target' => HasStatus::PLAYER,
            'contain' => false,
            'groups' => ['execute'],
            'message' => ActionImpossibleCauseEnum::DIRTY_RESTRICTION,
        ]));
        $metadata->addConstraint(new HasEquipment([
            'reach' => ReachEnum::ROOM,
            'equipments' => [EquipmentEnum::ASTRO_TERMINAL],
            'checkIfOperational' => true,
            'groups' => ['execute'],
            'message' => ActionImpossibleCauseEnum::BROKEN_EQUIPMENT,
        ]));
    }

    public function support(?LogParameterInterface $target, array $parameters): bool
    {
        return $target instanceof Planet;
    }

    public function getOutputQuantity(): int
    {
        $quantity = parent::getOutputQuantity();
        $daedlus = $this->player->getDaedalus();

        if ($daedlus->isCpuPriorityOn(NeronCpuPriorityEnum::ASTRONAVIGATION)) {
            $neronFriends = $daedlus->getNeronFriends();

            for ($i = 0; $i < $neronFriends; ++$i) {
                if ($this->randomService->isSuccessful(33)) {
                    ++$quantity;
                }
            }
        }

        return $quantity;
    }

    protected function checkResult(): ActionResult
    {
        $output = $this->getOutputQuantity();
        if ($output > 0) {
            $success = new Success();
            $success->setQuantity($output);

            return $success;
        }

        return new Fail();
    }

    protected function applyEffect(ActionResult $result): void
    {
        if ($result instanceof Fail) {
            return;
        }

        /** @var Planet $planet */
        $planet = $this->target;

        $this->planetService->revealPlanetSectors($planet, number: $result->getQuantityOrThrow());
    }
}
