<?php

declare(strict_types=1);

namespace Mush\Action\Actions;

use Mush\Action\Enum\ActionEnum;
use Mush\Action\Validator\ClassConstraint;
use Mush\Action\Validator\HasSkill;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Equipment\Enum\EquipmentEnum;
use Mush\RoomLog\Entity\LogParameterInterface;
use Mush\Skill\Enum\SkillEnum;
use Symfony\Component\Validator\Mapping\ClassMetadata;

final class BypassTerminal extends AccessTerminal
{
    protected ActionEnum $name = ActionEnum::BYPASS_TERMINAL;

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addConstraint(new HasSkill([
            'skill' => SkillEnum::BYPASS,
            'groups' => [ClassConstraint::VISIBILITY],
        ]));
    }

    public function support(?LogParameterInterface $target, array $parameters): bool
    {
        return $target instanceof GameEquipment && $target->getName() === EquipmentEnum::BIOS_TERMINAL;
    }
}
