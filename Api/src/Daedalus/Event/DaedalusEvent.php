<?php

declare(strict_types=1);

namespace Mush\Daedalus\Event;

use Mush\Modifier\Entity\Collection\ModifierCollection;

class DaedalusEvent extends DaedalusCycleEvent
{
    public const string START_DAEDALUS = 'start.daedalus';
    public const string FINISH_DAEDALUS = 'finish.daedalus';
    public const string FULL_DAEDALUS = 'full.daedalus';
    public const string DELETE_DAEDALUS = 'delete.daedalus';
    public const string TRAVEL_LAUNCHED = 'travel.launched';
    public const string TRAVEL_FINISHED = 'travel.finished';
    public const string CHANGED_ORIENTATION = 'changed.orientation';

    public function getModifiersByPriorities(array $priorities): ModifierCollection
    {
        $player = $this->author;

        // if no author, since Daedalus events are global events, we take every event modifiers from the ship and players to allow some fun effects to happen.
        // Rooms modifiers are not included. (Because no modifiers for room use that for now)
        if ($player === null) {
            $modifiers = $this->getDaedalus()->getAllModifiers()->toArray();
            foreach ($this->getDaedalus()->getAlivePlayers() as $alivePlayer) {
                $modifiers = [...$modifiers, ...$alivePlayer->getModifiers()->toArray()];
            }

            return new ModifierCollection($modifiers)->getEventModifiers($this, $priorities);
        }

        return $player->getAllModifiers()->getEventModifiers($this, $priorities);
    }
}
