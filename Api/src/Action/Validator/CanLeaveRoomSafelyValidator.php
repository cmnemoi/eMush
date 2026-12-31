<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

use Mush\Action\Actions\AbstractAction;
use Mush\Game\Event\VariableEventInterface;
use Mush\Game\Service\EventServiceInterface;
use Mush\Player\Enum\PlayerVariableEnum;
use Mush\Player\Event\PlayerVariableEvent;
use Mush\Status\Enum\StatusEnum;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class CanLeaveRoomSafelyValidator extends ConstraintValidator
{
    public function __construct(private EventServiceInterface $eventService) {}

    public function validate($value, Constraint $constraint): void
    {
        if (!$value instanceof AbstractAction) {
            throw new UnexpectedTypeException($value, AbstractAction::class);
        }

        if (!$constraint instanceof CanLeaveRoomSafely) {
            throw new UnexpectedTypeException($constraint, CanLeaveRoomSafely::class);
        }

        $player = $value->getPlayer();
        $room = $player->getPlace();

        if ($room->hasStatus(StatusEnum::FIRE)) {
            $event = new PlayerVariableEvent($player, PlayerVariableEnum::HEALTH_POINT, -$constraint->threshold, $value->getTags(), new \DateTime());

            /** @var PlayerVariableEvent $result */
            $result = $this->eventService->computeEventModifications($event, VariableEventInterface::CHANGE_VARIABLE);
            $threshold = $result->getRoundedQuantity();

            if ($player->getHealthPoint() <= abs($threshold)) {
                $this->context->buildViolation($constraint->message)
                    ->addViolation();
            }
        }
    }
}
