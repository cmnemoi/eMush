<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

use Mush\Action\Actions\AbstractAction;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Player\Entity\Player;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class PlaceNameValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        $action = $value;

        if (!$action instanceof AbstractAction) {
            throw new UnexpectedTypeException($action, AbstractAction::class);
        }

        if (!$constraint instanceof PlaceName) {
            throw new UnexpectedTypeException($constraint, PlaceName::class);
        }

        $target = $constraint->target ? $action->getTarget() : $action->getPlayer();
        if (!$target instanceof Player && !$target instanceof GameEquipment) {
            throw new \Exception("{$action->getActionName()}'s target must be a player or a gameEquipment");
        }
        $inside = \in_array($target->getPlace()->getName(), $constraint->places, true);

        if ($inside !== $constraint->isAt) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
