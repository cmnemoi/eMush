<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

use Mush\Action\Actions\AbstractAction;
use Mush\Disease\Service\DiseaseCauseServiceInterface;
use Mush\Player\Entity\Player;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class CanHaveDiseaseForCauseValidator extends ConstraintValidator
{
    public function __construct(private DiseaseCauseServiceInterface $diseaseCauseService) {}

    public function validate($value, Constraint $constraint): void
    {
        if (!$value instanceof AbstractAction) {
            throw new UnexpectedTypeException($value, AbstractAction::class);
        }

        if (!$constraint instanceof CanHaveDiseaseForCause) {
            throw new UnexpectedTypeException($constraint, CanHaveDiseaseForCause::class);
        }

        $player = $value->getTarget();
        if (!$player instanceof Player) {
            throw new UnexpectedTypeException($player, Player::class);
        }

        if ($this->diseaseCauseService->getAvailableDiseasesForCause($constraint->cause, $player)->isEmpty()) {
            $this->context->buildViolation($constraint->message)
                ->addViolation();
        }
    }
}
