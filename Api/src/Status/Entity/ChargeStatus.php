<?php

declare(strict_types=1);

namespace Mush\Status\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Mush\Action\Enum\ActionProviderOperationalStateEnum;
use Mush\Equipment\Entity\GameItem;
use Mush\Game\Entity\Collection\GameVariableCollection;
use Mush\Game\Entity\GameVariable;
use Mush\Game\Entity\GameVariableHolderInterface;
use Mush\Modifier\Enum\ModifierStrategyEnum;
use Mush\Place\Enum\RoomEnum;
use Mush\Player\Entity\Player;
use Mush\Project\Enum\ProjectName;
use Mush\Status\Entity\Config\ChargeStatusConfig;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Status\Enum\SkillPointsEnum;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

#[ORM\Entity]
class ChargeStatus extends Status implements GameVariableHolderInterface
{
    #[ORM\OneToOne(targetEntity: GameVariableCollection::class, cascade: ['ALL'])]
    private ChargeVariable $charge;

    public function __construct(StatusHolderInterface $statusHolder, ChargeStatusConfig $statusConfig)
    {
        parent::__construct($statusHolder, $statusConfig);

        $this->charge = new ChargeVariable($statusConfig);
    }

    public static function createNull(): self
    {
        $status = new self(statusHolder: Player::createNull(), statusConfig: ChargeStatusConfig::createNull());
        $status->setId(0);

        return $status;
    }

    public function getGameVariables(): GameVariableCollection
    {
        return $this->charge;
    }

    public function hasVariable(string $variableName): bool
    {
        return $this->charge->hasVariable($variableName);
    }

    public function getVariableByName(string $variableName): GameVariable
    {
        return $this->charge->getVariableByName($variableName);
    }

    public function getCharge(): int
    {
        return $this->getVariableByName($this->getName())->getValue();
    }

    public function setCharge(int $charge): static
    {
        $this->getVariableByName($this->getName())->setValue($charge);

        return $this;
    }

    public function setMaxCharge(int $charge): static
    {
        $this->getVariableByName($this->getName())->setMaxValue($charge);

        return $this;
    }

    public function setChargeToMax(): static
    {
        $this->getVariableByName($this->getName())->setValue($this->getMaxChargeOrThrow());

        return $this;
    }

    public function isCharged(): bool
    {
        return !$this->getVariableByName($this->getName())->isMin();
    }

    public function isChargedToMax(): bool
    {
        return $this->getCharge() === $this->getMaxChargeOrThrow();
    }

    public function getStatusConfig(): ChargeStatusConfig
    {
        if (!$this->statusConfig instanceof ChargeStatusConfig) {
            throw new UnexpectedTypeException($this->statusConfig, ChargeStatusConfig::class);
        }

        return $this->statusConfig;
    }

    public function getChargeVisibility(): string
    {
        return $this->getStatusConfig()->getChargeVisibility();
    }

    public function getStrategy(): ?string
    {
        return $this->getStatusConfig()->getChargeStrategy();
    }

    public function getDischargeStrategies(): ?array
    {
        return $this->getStatusConfig()->getDischargeStrategies();
    }

    public function hasDischargeStrategy(string $strategy): bool
    {
        $dischargeStrategies = $this->getDischargeStrategies();
        if ($dischargeStrategies === null) {
            return false;
        }

        return \in_array($strategy, $dischargeStrategies, strict: true);
    }

    public function getThreshold(): ?int
    {
        return $this->getVariableByName($this->getName())->getMaxValue();
    }

    public function isAutoRemove(): bool
    {
        return $this->getStatusConfig()->isAutoRemove();
    }

    public function getUsedCharge(string $actionName): ?self
    {
        if ($this->hasDischargeStrategy($actionName)) {
            return $this;
        }

        return null;
    }

    public function getOperationalStatus(string $actionName, ?string $strategy = null): ActionProviderOperationalStateEnum
    {
        $owner = $this->getOwner();
        if ($strategy === ModifierStrategyEnum::EXPLORATION_SECTOR_SELECTION_MODIFIER && $owner instanceof Player) {
            if ($owner->isActivelyExploring() === false) {
                return ActionProviderOperationalStateEnum::DEACTIVATED;
            }
        }

        if ($this->hasDischargeStrategy($actionName) && !$this->isCharged()) {
            return ActionProviderOperationalStateEnum::DISCHARGED;
        }

        return ActionProviderOperationalStateEnum::OPERATIONAL;
    }

    public function getMaxChargeOrThrow(): int
    {
        $maxCharge = $this->getVariableByName($this->getName())->getMaxValue();
        if ($maxCharge === null) {
            throw new \LogicException('Max charge is not set for {$this->getName()} status.');
        }

        return $maxCharge;
    }

    public function getMaturationTimeOrThrow(): int
    {
        if ($this->getName() !== EquipmentStatusEnum::PLANT_YOUNG) {
            throw new \LogicException("Charge status should be plant_young status for its maturation time be calculated, got {$this->getName()} instead.");
        }

        return $this->getMaxChargeOrThrow();
        // This is the previous effect of Nano-ladybugs (shorten maturation time by 4 cycles), commentated out but kept, in case we want to revert, or reimplement it in a "legacy" setting
        /*
        $plant = $this->getItemOwnerOrThrow();
        $maturationTime = $this->getMaxChargeOrThrow();

        $parasiteElimProject = $plant->getDaedalus()->getProjectByName(ProjectName::PARASITE_ELIM);

        if ($parasiteElimProject->isFinished() && $plant->isInPlaceByName(RoomEnum::HYDROPONIC_GARDEN)) {
            $maturationTime -= $parasiteElimProject->getActivationRate();
        }

        return $maturationTime;
        */
    }

    public function hasAnyActionTypes(array $expectedActionTypes): bool
    {
        $skillActionTypes = $this->getSkillActionTypes()->map(
            static fn (string $actionType) => $actionType
        )->toArray();

        return \count(array_intersect($skillActionTypes, $expectedActionTypes)) > 0;
    }

    public function getSkillPointsName(): string
    {
        return SkillPointsEnum::getPointNameFromStatusName($this->getName());
    }

    public function getSkillActionTypes(): ArrayCollection
    {
        return SkillPointsEnum::getPointsActionTypesFromStatusName($this->getName());
    }

    private function getItemOwnerOrThrow(): GameItem
    {
        $owner = $this->getOwner();
        if (!$owner instanceof GameItem) {
            throw new \LogicException("{$owner->getName()} entity should be a GameItem, got {$owner->getClassName()} instead.");
        }

        return $owner;
    }
}
