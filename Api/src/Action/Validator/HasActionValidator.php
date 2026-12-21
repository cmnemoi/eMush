<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

use Mush\Action\Actions\AbstractAction;
use Mush\Action\Entity\Action;
use Mush\Action\Entity\ActionConfig;
use Mush\Action\Entity\ActionProviderInterface;
use Mush\Action\Enum\ActionRangeEnum;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Player\Entity\Player;
use Mush\Skill\Entity\Skill;
use Mush\Status\Entity\Status;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class HasActionValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$value instanceof AbstractAction) {
            throw new UnexpectedTypeException($value, AbstractAction::class);
        }

        if (!$constraint instanceof HasAction) {
            throw new UnexpectedTypeException($constraint, HasAction::class);
        }

        $actionConfig = $value->getActionConfig();
        $actionProvider = $value->getActionProvider();

        if (!($this->providerHasActionConfig($actionProvider, $actionConfig) && $this->playerBearsEquipmentIfRequired($value))) {
            $this->context->buildViolation($constraint->message)
                ->addViolation();
        }
    }

    /**
     * The exact config is required, as several configs share an action name (e.g. repair_percent_1 and repair_percent_50).
     */
    private function providerHasActionConfig(ActionProviderInterface $actionProvider, ActionConfig $actionConfig): bool
    {
        return $actionProvider
            ->getProvidedActions($actionConfig->getDisplayHolder(), [$actionConfig->getRange()])
            ->exists(fn (int $key, Action $action) => $action->getActionConfig() === $actionConfig
                && $this->canStandInFor($actionProvider, $action->getActionProvider()));
    }

    /**
     * Containers (a room, a player) list the actions of what they hold, but cannot stand in for it:
     * the granting entity's own state (broken, charges...) must be the one checked.
     * A player may still stand in for their own skills and statuses, which have no such state.
     */
    private function canStandInFor(ActionProviderInterface $sentProvider, ActionProviderInterface $grantingProvider): bool
    {
        if ($sentProvider === $grantingProvider) {
            return true;
        }

        return $sentProvider instanceof Player && $this->isOwnSkillOrStatus($grantingProvider, $sentProvider);
    }

    private function isOwnSkillOrStatus(ActionProviderInterface $actionProvider, Player $player): bool
    {
        return match (true) {
            $actionProvider instanceof Skill => $actionProvider->getPlayer() === $player,
            $actionProvider instanceof Status => $actionProvider->getOwner() === $player,
            default => false,
        };
    }

    /**
     * A PLAYER-range action is granted by something the player bears: equipment must be in their inventory.
     */
    private function playerBearsEquipmentIfRequired(AbstractAction $action): bool
    {
        $actionProvider = $action->getActionProvider();
        if ($action->getActionConfig()->getRange() !== ActionRangeEnum::PLAYER || !$actionProvider instanceof GameEquipment) {
            return true;
        }

        return $actionProvider->getPlayer() === $action->getPlayer();
    }
}
