<?php

declare(strict_types=1);

namespace Mush\Status\Event;

use Mush\Daedalus\Entity\Daedalus;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Game\Enum\TitleEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Event\AbstractGameEvent;
use Mush\Modifier\Entity\Collection\ModifierCollection;
use Mush\Modifier\Entity\ModifierHolderInterface;
use Mush\Place\Entity\Place;
use Mush\Player\Entity\Collection\PlayerCollection;
use Mush\Player\Entity\Player;
use Mush\Player\Event\PlayerHighlightSourceEventInterface;
use Mush\Player\ValueObject\PlayerHighlight;
use Mush\Player\ValueObject\PlayerHighlightTargetInterface;
use Mush\RoomLog\Event\LoggableEventInterface;
use Mush\Status\Entity\Config\StatusConfig;
use Mush\Status\Entity\Status;
use Mush\Status\Entity\StatusHolderInterface;
use Mush\Status\Enum\EquipmentStatusEnum;
use Mush\Triumph\Enum\TriumphTarget;
use Mush\Triumph\Event\TriumphSourceEventInterface;
use Mush\Triumph\Event\TriumphSourceEventTrait;

class StatusEvent extends AbstractGameEvent implements LoggableEventInterface, TriumphSourceEventInterface, PlayerHighlightSourceEventInterface
{
    use TriumphSourceEventTrait;

    public const string STATUS_APPLIED = 'status.applied';
    public const string STATUS_DELETED = 'status.deleted';
    public const string STATUS_REMOVED = 'status.removed';

    protected Status $status;
    protected StatusHolderInterface $holder;
    protected ?StatusHolderInterface $target = null;
    protected Daedalus $daedalus;
    protected ?GameEquipment $gameEquipmentToDelete = null; // use this to delete an equipment after deleting a status to avoid infinite loop.

    protected string $visibility = VisibilityEnum::HIDDEN;

    public function __construct(
        Status $status,
        StatusHolderInterface $holder,
        array $tags,
        \DateTime $time,
        ?StatusHolderInterface $target = null
    ) {
        $this->status = $status;
        $this->holder = $holder;
        $this->daedalus = $holder->getDaedalus();
        $this->target = $target;

        parent::__construct($tags, $time);
        $this->addTag($status->getName());
        $this->addTag($holder->getName());
    }

    public function getHighlightName(): string
    {
        return $this->status->getName();
    }

    public function getHighlightResult(): string
    {
        return PlayerHighlight::SUCCESS;
    }

    public function getHighlightTarget(): PlayerHighlightTargetInterface
    {
        $holder = match ($this->status->getName()) {
            EquipmentStatusEnum::HIDDEN => $this->holder,
            default => throw new \LogicException("Unknown highlight target for status {$this->status->getName()}"),
        };

        if (!$holder instanceof PlayerHighlightTargetInterface) {
            throw new \LogicException(\sprintf(
                'Status holder %s does not implement PlayerHighlightTargetInterface',
                \get_class($holder)
            ));
        }

        return $holder;
    }

    public function hasHighlightTarget(): bool
    {
        return match ($this->status->getName()) {
            EquipmentStatusEnum::HIDDEN => true,
            default => false,
        };
    }

    public function getStatus(): Status
    {
        return $this->status;
    }

    public function getStatusName(): string
    {
        return $this->status->getName();
    }

    public function getStatusHolder(): StatusHolderInterface
    {
        return $this->holder;
    }

    public function getGameEquipmentStatusHolder(): GameEquipment
    {
        return $this->holder instanceof GameEquipment ? $this->holder : throw new \RuntimeException('The holder of this status is not a GameEquipment');
    }

    public function getPlayerStatusHolder(): Player
    {
        return $this->holder instanceof Player ? $this->holder : throw new \RuntimeException('The holder of this status is not a Player');
    }

    public function getPlayerStatusHolderOrDefault(): Player
    {
        return $this->holder instanceof Player ? $this->holder : Player::createNull();
    }

    public function getStatusConfig(): StatusConfig
    {
        return $this->status->getStatusConfig();
    }

    public function getStatusTarget(): ?StatusHolderInterface
    {
        return $this->target;
    }

    public function getStatusTargetOrThrow(): StatusHolderInterface
    {
        return $this->target ?? throw new \RuntimeException("Target for status {$this->status->getName()} not found.");
    }

    public function setStatusTarget(?StatusHolderInterface $target): self
    {
        $this->target = $target;

        return $this;
    }

    public function setVisibility(string $visibility): self
    {
        $this->visibility = $visibility;

        return $this;
    }

    public function getVisibility(): string
    {
        return $this->visibility;
    }

    public function getPlace(): ?Place
    {
        if ($this->holder instanceof Place) {
            return $this->holder;
        }
        if ($this->holder instanceof Player) {
            return $this->holder->getPlace();
        }
        if ($this->holder instanceof GameEquipment) {
            return $this->holder->getPlace();
        }

        return null;
    }

    public function getPlaceOrThrow(): Place
    {
        return $this->getPlace() ?? throw new \LogicException('This status event does not have a place');
    }

    public function getLogParameters(): array
    {
        $parameters = [];
        if ($this->holder instanceof Player || $this->holder instanceof GameEquipment) {
            $parameters[$this->holder->getLogKey()] = $this->holder->getLogName();
        }

        if ($this->target instanceof Player || $this->target instanceof GameEquipment) {
            $parameters['target_' . $this->target->getLogKey()] = $this->target->getLogName();
        }

        return $parameters;
    }

    public function getModifiersByPriorities(array $priorities): ModifierCollection
    {
        $holder = $this->holder;

        if ($holder instanceof ModifierHolderInterface) {
            return $holder->getAllModifiers()->getEventModifiers($this, $priorities);
        }

        return new ModifierCollection();
    }

    public function getDaedalus(): Daedalus
    {
        return $this->daedalus;
    }

    public function setGameEquipmentToDelete(?GameEquipment $gameEquipment): self
    {
        $this->gameEquipmentToDelete = $gameEquipment;

        return $this;
    }

    public function getGameEquipmentToDelete(): ?GameEquipment
    {
        return $this->gameEquipmentToDelete;
    }

    protected function addEventTags(): void
    {
        if ($this->holder instanceof Player && $this->holder->isMush()) {
            $this->addTag(self::MUSH_SUBJECT);
        }
    }

    protected function getEventSpecificTargets(TriumphTarget $targetSetting, PlayerCollection $scopeTargets): PlayerCollection
    {
        return match ($targetSetting) {
            TriumphTarget::AUTHOR => $scopeTargets->filter(fn (Player $player) => $player->equals($this->getStatusTargetOrThrow())),
            TriumphTarget::COMMANDER => $scopeTargets->filter(static fn (Player $player) => $player->hasTitle(TitleEnum::COMMANDER)),
            TriumphTarget::EVENT_SUBJECT => $scopeTargets->filter(fn (Player $player) => $player->equals($this->getPlayerStatusHolder())),
            default => throw new \LogicException("Triumph target {$targetSetting->toString()} is not supported"),
        };
    }
}
