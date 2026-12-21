<?php

declare(strict_types=1);

namespace Mush\Action\Actions;

use Mush\Action\Entity\ActionResult\ActionResult;
use Mush\Action\Entity\ActionResult\Success;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Enum\ActionImpossibleCauseEnum;
use Mush\Action\Validator\ClassConstraint;
use Mush\Action\Validator\GameVariableLevel;
use Mush\Action\Validator\HasSkill;
use Mush\Action\Validator\HasStatus;
use Mush\Action\Validator\PlaceType;
use Mush\Daedalus\Enum\DaedalusVariableEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Event\VariableEventInterface;
use Mush\Player\Enum\PlayerVariableEnum;
use Mush\Player\Event\PlayerVariableEvent;
use Mush\RoomLog\Entity\LogParameterInterface;
use Mush\Skill\Enum\SkillEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Symfony\Component\Validator\Mapping\ClassMetadata;

/**
 * Class implementing the "Phagocyte" action.
 *
 * For 0 PA, A Mush Can Consume one spore to gain 4 action points and 4 health points
 *
 * More info : http://mushpedia.com/wiki/Phagocyte
 */
class Phagocyte extends AbstractAction
{
    protected ActionEnum $name = ActionEnum::PHAGOCYTE;

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addConstraint(new HasSkill([
            'skill' => SkillEnum::PHAGOCYTE,
            'groups' => [ClassConstraint::VISIBILITY],
        ]));
        $metadata->addConstraint(new HasStatus(['status' => PlayerStatusEnum::MUSH, 'target' => HasStatus::PLAYER, 'groups' => ['visibility']]));
        $metadata->addConstraint(new GameVariableLevel([
            'target' => GameVariableLevel::PLAYER,
            'checkMode' => GameVariableLevel::IS_MIN,
            'variableName' => DaedalusVariableEnum::SPORE,
            'groups' => ['execute'],
            'message' => ActionImpossibleCauseEnum::PHAGOCYTE_NO_SPORE,
        ]));
        $metadata->addConstraint(new PlaceType(['groups' => ['execute'], 'type' => 'planet', 'allowIfTypeMatches' => false, 'message' => ActionImpossibleCauseEnum::ON_PLANET]));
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
        // The Player consume a spore
        $sporeLossEvent = new PlayerVariableEvent(
            $this->player,
            PlayerVariableEnum::SPORE,
            -1,
            $this->getActionConfig()->getActionTags(),
            new \DateTime()
        );
        $this->eventService->callEvent($sporeLossEvent, VariableEventInterface::CHANGE_VARIABLE);

        // The Player gains 4 :hp:
        $healthPointGainEvent = new PlayerVariableEvent(
            $this->player,
            PlayerVariableEnum::HEALTH_POINT,
            4,
            $this->getActionConfig()->getActionTags(),
            new \DateTime(),
        );
        $healthPointGainEvent->setVisibility(VisibilityEnum::PRIVATE);
        $this->eventService->callEvent($healthPointGainEvent, VariableEventInterface::CHANGE_VARIABLE);

        // The Player gains 4 :pa:
        $actionPointGainEvent = new PlayerVariableEvent(
            $this->player,
            PlayerVariableEnum::ACTION_POINT,
            4,
            $this->getActionConfig()->getActionTags(),
            new \DateTime(),
        );
        $actionPointGainEvent->setVisibility(VisibilityEnum::PRIVATE);
        $this->eventService->callEvent($actionPointGainEvent, VariableEventInterface::CHANGE_VARIABLE);
    }
}
