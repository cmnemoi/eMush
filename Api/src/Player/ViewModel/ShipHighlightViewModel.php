<?php

declare(strict_types=1);

namespace Mush\Player\ViewModel;

use Mush\Player\Enum\ShipHighlightEnum;

final readonly class ShipHighlightViewModel
{
    public function __construct(
        public ShipHighlightEnum $key,
        public ?int $count = null,
    ) {}

    /**
     * Highlights of a ship, in display order. Counted highlights are omitted when nothing happened.
     *
     * @return self[]
     */
    public static function listFromQueryRow(array $row): array
    {
        return array_values(array_filter([
            self::dayReached((int) $row['ship_end_day']),
            self::countedIfPositive(ShipHighlightEnum::MUSH, (int) $row['mush_amount']),
            self::countedIfPositive(ShipHighlightEnum::SPORES_EXTRACTED, (int) $row['spores_extracted']),
            self::countedIfPositive(ShipHighlightEnum::PROJECTS, (int) $row['nb_projects']),
            self::countedIfPositive(ShipHighlightEnum::RESEARCHES, (int) $row['nb_researches']),
            self::countedIfPositive(ShipHighlightEnum::EXPLORATIONS, (int) $row['nb_explorations']),
            self::uncountedIf(ShipHighlightEnum::PLASMA_SHIELD, (bool) $row['plasma_shield_completed']),
            self::uncountedIf(ShipHighlightEnum::PILGRED, (bool) $row['pilgred_completed']),
            self::uncountedIf(ShipHighlightEnum::RETRO_FUNGAL_SERUM, (bool) $row['rfs_completed']),
            self::countedIfPositive(ShipHighlightEnum::STARMAP_FRAGMENTS, (int) $row['starmap_fragments_found']),
            self::countedIfPositive(ShipHighlightEnum::MANKAROG_KILLS, (int) $row['mankarog_kill_count']),
            self::countedIfPositive(ShipHighlightEnum::ROCKETS_LAUNCHED, (int) $row['rocket_launched']),
            self::uncountedIf(ShipHighlightEnum::TREASURE_HUNT, (bool) $row['treasure_hunt_completed']),
        ]));
    }

    public function toArray(): array
    {
        return [
            'key' => $this->key->value,
            'count' => $this->count,
        ];
    }

    private static function countedIfPositive(ShipHighlightEnum $key, int $count): ?self
    {
        return $count > 0 ? new self($key, $count) : null;
    }

    private static function uncountedIf(ShipHighlightEnum $key, bool $condition): ?self
    {
        return $condition ? new self($key) : null;
    }

    private static function dayReached(int $day): ?self
    {
        $key = ShipHighlightEnum::fromDayReached($day);

        return $key === null ? null : new self($key);
    }
}
