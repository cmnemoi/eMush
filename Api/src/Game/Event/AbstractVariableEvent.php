<?php

declare(strict_types=1);

namespace Mush\Game\Event;

use Mush\Game\Entity\GameVariable;

class AbstractVariableEvent extends AbstractGameEvent implements VariableEventInterface
{
    public const string MODIFY_VALUE = 'modify.value';
    public const string PROJECT_EFFICIENCY = 'project.efficiency';

    private float $quantity;
    private string $variableName;

    private GameVariable $gameVariable; // a variable not saved anywhere or linked to anything for using VariableModifier on it

    public function __construct(
        string $variableName,
        float $quantity,
        array $tags,
        \DateTime $time,
    ) {
        $this->tags = $tags;
        $this->time = $time;

        $this->variableName = $variableName;
        $this->quantity = $quantity;

        $this->gameVariable = new GameVariable(null, $variableName, (int) $quantity);
    }

    public function getRoundedQuantity(): int
    {
        return $this->getVariable()->getValueInRange((int) $this->quantity);
    }

    public function getQuantity(): float
    {
        return $this->quantity;
    }

    public function setQuantity(float $quantity): self
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getVariableName(): string
    {
        return $this->variableName;
    }

    public function getVariable(): GameVariable
    {
        return $this->gameVariable;
    }
}
