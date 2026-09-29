<?php

declare(strict_types=1);

namespace Mush\Modifier\Entity\Collection;

use Doctrine\Common\Collections\ArrayCollection;
use Mush\Game\Event\AbstractGameEvent;
use Mush\Modifier\Entity\Config\AbstractModifierConfig;
use Mush\Modifier\Entity\Config\DirectModifierConfig;
use Mush\Modifier\Entity\Config\EventModifierConfig;
use Mush\Modifier\Entity\Config\ExplorationEventModifierConfig;
use Mush\Modifier\Entity\GameModifier;
use Mush\Modifier\Entity\ModifierProviderInterface;

/**
 * @template-extends ArrayCollection<int, GameModifier>
 */
class ModifierCollection extends ArrayCollection
{
    public function addModifiers(self $modifierCollection): self
    {
        return new self(array_merge($this->toArray(), $modifierCollection->toArray()));
    }

    /**
     * `ModifierCollection::sortModifiers` sort modifiers by priority order.
     */
    public function sortModifiers(): self
    {
        $array = $this->toArray();

        usort($array, static function ($a, $b) {
            return ($a->getModifierConfig()->getPriorityAsInteger() < $b->getModifierConfig()->getPriorityAsInteger()) ? -1 : 1;
        });

        return new self($array);
    }

    public function getModifierFromConfigAndProvider(
        AbstractModifierConfig $modifierConfig,
        ModifierProviderInterface $modifierProvider
    ): ?GameModifier {
        $modifier = $this->filter(
            static fn (GameModifier $modifier) => $modifier->getModifierConfig() === $modifierConfig
            && $modifier->getModifierProvider() === $modifierProvider
        )->first();

        return $modifier ?: null;
    }

    public function getEventModifiers(AbstractGameEvent $event, array $priorities): self
    {
        return $this->filter(static fn (GameModifier $modifier) => (
            ($modifierConfig = $modifier->getModifierConfig()) instanceof EventModifierConfig
            && \in_array($modifierConfig->getPriority(), $priorities, true)
            && $modifierConfig->doModifierApplies($event)
        ));
    }

    public function getExplorationEventModifiers(AbstractGameEvent $event, array $priorities): self
    {
        return $this->filter(static fn (GameModifier $modifier) => (
            ($modifierConfig = $modifier->getModifierConfig()) instanceof ExplorationEventModifierConfig
            && \in_array($modifierConfig->getPriority(), $priorities, true)
            && $modifierConfig->doModifierApplies($event)
        ));
    }

    public function getDirectModifiers(): self
    {
        return $this->filter(
            static fn (GameModifier $modifier) => (
                $modifier->getModifierConfig()
            ) instanceof DirectModifierConfig
        );
    }

    public function getTargetModifiers(bool $condition): self
    {
        return $this->filter(static fn (GameModifier $modifier) => (
            ($modifierConfig = $modifier->getModifierConfig()) instanceof EventModifierConfig
            && $modifierConfig->getApplyWhenTargeted() === $condition
        ));
    }

    public function getByModifierNameOrThrow(string $modifierName): GameModifier
    {
        /*warning: modifiers' modifierName-s aren't unique.
        This causes problems for, for example, vomiting_consume and vomiting_move_random_40 which share the same modifierName for log key purposes.
        This function is only ever called in game for modifiers with a unique modifierName, but... something to keep in mind for cests...
        (in the above example, you can test vomiting_move_random_40 using slight_nausea, which has the latter without the former!)*/
        $modifier = $this->filter(static fn (GameModifier $modifier) => $modifier->getModifierNameOrNull() === $modifierName)->first() ?: null;

        if ($modifier === null) {
            throw new \RuntimeException("Modifier with name {$modifierName} not found.");
        }

        return $modifier;
    }

    public function getByModifierNameOrNull(string $modifierName): ?GameModifier
    {
        /*warning: modifiers' modifierName-s aren't unique.
        This causes problems for, for example, vomiting_consume and vomiting_move_random_40 which share the same modifierName for log key purposes.
        This function is only ever called in game for modifiers with a unique modifierName, but... something to keep in mind for cests...
        (in the above example, you can test vomiting_move_random_40 using slight_nausea, which has the latter without the former!)*/
        $modifier = $this->filter(static fn (GameModifier $modifier) => $modifier->getModifierNameOrNull() === $modifierName)->first() ?: null;

        return $modifier;
    }
}
