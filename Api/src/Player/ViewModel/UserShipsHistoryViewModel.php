<?php

declare(strict_types=1);

namespace Mush\Player\ViewModel;

use Mush\Game\ViewModel\ViewModelInterface;

final readonly class UserShipsHistoryViewModel implements ViewModelInterface
{
    public function __construct(
        public string $character,
        public int $dayDeath,
        public int $cycleDeath,
        /** @var ShipHighlightViewModel[] $highlights */
        public array $highlights,
        public int $triumph,
        public string $endCause,
        public int $shipEndDay,
        public int $shipEndCycle,
        public string $shipEndCause,
        public int $daedalusId,
        public bool $playerWasMush,
    ) {}

    public static function fromQueryRow(array $row): self
    {
        return new self(
            (string) $row['character_name'],
            (int) $row['day_death'],
            (int) $row['cycle_death'],
            ShipHighlightViewModel::listFromQueryRow($row),
            (int) $row['triumph'],
            (string) $row['end_cause'],
            (int) $row['ship_end_day'],
            (int) $row['ship_end_cycle'],
            (string) $row['ship_end_cause'],
            (int) $row['daedalus_id'],
            (bool) $row['was_mush'],
        );
    }
}
