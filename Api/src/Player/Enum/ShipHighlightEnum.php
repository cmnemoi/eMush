<?php

declare(strict_types=1);

namespace Mush\Player\Enum;

enum ShipHighlightEnum: string
{
    case MUSH = 'mush';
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
}
