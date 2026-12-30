<?php

declare(strict_types=1);

namespace Mush\Player\Enum;

enum ShipHighlightEnum: string
{
    case MUSH = 'mush';
    case SPORES_EXTRACTED = 'spores_extracted';
    case PROJECTS = 'projects';
    case RESEARCHES = 'researches';
    case PLASMA_SHIELD = 'plasma_shield';
    case PILGRED = 'pilgred';
    case RETRO_FUNGAL_SERUM = 'retro_fungal_serum';
    case EXPLORATIONS = 'explorations';
    case STARMAP_FRAGMENTS = 'starmap_fragments';
    case MANKAROG_KILLS = 'mankarog_kills';
    case ROCKETS_LAUNCHED = 'rockets_launched';
    case TREASURE_HUNT = 'treasure_hunt';
    case DAY_15_REACHED = 'day_15_reached';
    case DAY_20_REACHED = 'day_20_reached';
    case DAY_30_REACHED = 'day_30_reached';

    public static function fromDayReached(int $day): ?self
    {
        return match (true) {
            $day >= 30 => self::DAY_30_REACHED,
            $day >= 20 => self::DAY_20_REACHED,
            $day >= 15 => self::DAY_15_REACHED,
            default => null,
        };
    }

    /**
     * @return self[]
     */
    public static function getCounted(): array
    {
        return [
            self::MUSH,
            self::SPORES_EXTRACTED,
            self::PROJECTS,
            self::RESEARCHES,
            self::EXPLORATIONS,
            self::STARMAP_FRAGMENTS,
            self::MANKAROG_KILLS,
            self::ROCKETS_LAUNCHED,
        ];
    }

    /**
     * @return self[]
     */
    public static function getUncounted(): array
    {
        return [
            self::PLASMA_SHIELD,
            self::PILGRED,
            self::RETRO_FUNGAL_SERUM,
            self::TREASURE_HUNT,
        ];
    }
}
