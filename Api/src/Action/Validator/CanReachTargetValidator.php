<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

use Mush\Action\Actions\AbstractAction;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class CanReachTargetValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$value instanceof AbstractAction) {
            throw new UnexpectedTypeException($value, AbstractAction::class);
        }

        if (!$constraint instanceof CanReachTarget) {
            throw new UnexpectedTypeException($constraint, CanReachTarget::class);
        }

        $actionProvider = $value->getActionProvider();

        $player = $value->getPlayer();

        if ($actionProvider->canPlayerReach($player) === false && $value->doesProviderNeedToBeReached()) {
            $this->context->buildViolation($constraint->message)
                ->addViolation();
        }
    }
}
