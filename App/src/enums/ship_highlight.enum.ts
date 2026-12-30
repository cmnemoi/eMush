import { getImgUrl } from "@/utils/getImgUrl";

export enum ShipHighlightEnum {
    MUSH = 'mush',
    SPORES_EXTRACTED = 'spores_extracted',
    PROJECTS = 'projects',
    RESEARCHES = 'researches',
    PLASMA_SHIELD = 'plasma_shield',
    PILGRED = 'pilgred',
    RETRO_FUNGAL_SERUM = 'retro_fungal_serum',
    EXPLORATIONS = 'explorations',
    STARMAP_FRAGMENTS = 'starmap_fragments',
    MANKAROG_KILLS = 'mankarog_kills',
    ROCKETS_LAUNCHED = 'rockets_launched',
    TREASURE_HUNT = 'treasure_hunt',
    DAY_15_REACHED = 'day_15_reached',
    DAY_20_REACHED = 'day_20_reached',
    DAY_30_REACHED = 'day_30_reached'
}

export const COUNTED_SHIP_HIGHLIGHTS: ShipHighlightEnum[] = [
    ShipHighlightEnum.MUSH,
    ShipHighlightEnum.SPORES_EXTRACTED,
    ShipHighlightEnum.PROJECTS,
    ShipHighlightEnum.RESEARCHES,
    ShipHighlightEnum.EXPLORATIONS,
    ShipHighlightEnum.STARMAP_FRAGMENTS,
    ShipHighlightEnum.MANKAROG_KILLS,
    ShipHighlightEnum.ROCKETS_LAUNCHED
];

export const UNCOUNTED_SHIP_HIGHLIGHTS: ShipHighlightEnum[] = [
    ShipHighlightEnum.PLASMA_SHIELD,
    ShipHighlightEnum.PILGRED,
    ShipHighlightEnum.RETRO_FUNGAL_SERUM,
    ShipHighlightEnum.TREASURE_HUNT
];

export type ShipHighlightConfig = { title: string; description: string; img: string };

function highlight(key: ShipHighlightEnum, img: string): ShipHighlightConfig {
    return {
        title: `userProfile.shipHistory.highlight.${key}.title`,
        description: `userProfile.shipHistory.highlight.${key}.description`,
        img: getImgUrl(img)
    };
}

export const ShipHighlightRecord: Record<ShipHighlightEnum, ShipHighlightConfig> = {
    [ShipHighlightEnum.MUSH]: highlight(ShipHighlightEnum.MUSH, 'status/mush.png'),
    [ShipHighlightEnum.SPORES_EXTRACTED]: highlight(ShipHighlightEnum.SPORES_EXTRACTED, 'status/spore.png'),
    [ShipHighlightEnum.PROJECTS]: highlight(ShipHighlightEnum.PROJECTS, 'achievements/conceptor.png'),
    [ShipHighlightEnum.RESEARCHES]: highlight(ShipHighlightEnum.RESEARCHES, 'achievements/research_digged.png'),
    [ShipHighlightEnum.PLASMA_SHIELD]: highlight(ShipHighlightEnum.PLASMA_SHIELD, 'plasma.png'),
    [ShipHighlightEnum.PILGRED]: highlight(ShipHighlightEnum.PILGRED, 'ui_icons/action_points/pa_pilgred.png'),
    [ShipHighlightEnum.RETRO_FUNGAL_SERUM]: highlight(ShipHighlightEnum.RETRO_FUNGAL_SERUM, 'ui_icons/rf_serum.png'),
    [ShipHighlightEnum.EXPLORATIONS]: highlight(ShipHighlightEnum.EXPLORATIONS, 'achievements/explorer.png'),
    [ShipHighlightEnum.STARMAP_FRAGMENTS]: highlight(ShipHighlightEnum.STARMAP_FRAGMENTS, 'ui_icons/starmap_fragment.png'),
    [ShipHighlightEnum.MANKAROG_KILLS]: highlight(ShipHighlightEnum.MANKAROG_KILLS, 'achievements/mankarog.png'),
    [ShipHighlightEnum.ROCKETS_LAUNCHED]: highlight(ShipHighlightEnum.ROCKETS_LAUNCHED, 'ui_icons/rocket.png'),
    [ShipHighlightEnum.TREASURE_HUNT]: highlight(ShipHighlightEnum.TREASURE_HUNT, 'achievements/treasure.png'),
    [ShipHighlightEnum.DAY_15_REACHED]: highlight(ShipHighlightEnum.DAY_15_REACHED, 'achievements/day15.png'),
    [ShipHighlightEnum.DAY_20_REACHED]: highlight(ShipHighlightEnum.DAY_20_REACHED, 'achievements/day20.png'),
    [ShipHighlightEnum.DAY_30_REACHED]: highlight(ShipHighlightEnum.DAY_30_REACHED, 'achievements/day30.png')
};
