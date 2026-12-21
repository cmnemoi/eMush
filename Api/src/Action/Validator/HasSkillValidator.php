<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

use Mush\Action\Actions\AbstractAction;
use Mush\Player\Entity\Player;
use Mush\Skill\Enum\SkillEnum;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class HasSkillValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$value instanceof AbstractAction) {
            throw new UnexpectedTypeException($value, AbstractAction::class);
        }

        if (!$constraint instanceof HasSkill) {
            throw new UnexpectedTypeException($constraint, HasSkill::class);
        }

        if ($this->isSkillNotRequired($value, $constraint)) {
            return;
        }

        $skillHolder = $this->getSkillHolder($value, $constraint);

        if ($skillHolder === null || $this->hasAnyRequiredSkill($skillHolder, $constraint) === false) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }

    private function isSkillNotRequired(AbstractAction $action, HasSkill $constraint): bool
    {
        return $constraint->actionConfig !== null && $action->getActionConfig()->getName() !== $constraint->actionConfig;
    }

    private function getSkillHolder(AbstractAction $action, HasSkill $constraint): ?Player
    {
        return match ($constraint->target) {
            HasSkill::PLAYER => $action->getPlayer(),
            HasSkill::PARAMETER => $this->getPlayerTarget($action),
            default => throw new \LogicException("Unsupported HasSkill target: {$constraint->target}"),
        };
    }

    private function getPlayerTarget(AbstractAction $action): ?Player
    {
        $target = $action->getTarget();

        return $target instanceof Player ? $target : null;
    }

    private function hasAnyRequiredSkill(Player $player, HasSkill $constraint): bool
    {
        $requiredSkills = [$constraint->skill, ...$constraint->alternativeSkills];

        return array_any($requiredSkills, static fn (SkillEnum $skill) => $player->hasStandaloneSkill($skill));
    }
}
