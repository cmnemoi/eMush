import { getImgUrl } from "@/utils/getImgUrl";

export enum EndCauseEnum {
    EDEN = 'eden',
    EDEN_INFECTED = 'eden_infected',
    KILLED_BY_NERON = 'killed_by_neron',
    SOL_RETURN = 'sol_return',
    SOL_RETURN_INFECTED = 'sol_return_infected',
    DAEDALUS_DESTROYED = 'daedalus_destroyed',
    STILL_LIVING = 'still_living',
    SUICIDE = 'suicide',
    SUPER_NOVA = 'super_nova',
    ALIEN_ABDUCTED = 'alien_abducted',
    ASSASSINATED = 'assassinated',
    DEPRESSION = 'depression',
    ASPHYXIA = 'asphyxia',
    ABANDONED = 'abandoned',
    ALLERGY = 'allergy',
    SELF_EXTRACTED = 'self_extracted',
    EXPLORATION = 'exploration',
    EXPLORATION_COMBAT = 'exploration_combat',
    EXPLORATION_LOST = 'exploration_lost',
    ELECTROCUTED = 'electrocuted',
    INJURY = 'injury',
    BURNT = 'burnt',
    CLUMSINESS = 'clumsiness',
    CLUMSINESS_CAT = 'clumsiness_cat',
    SPACE_BATTLE = 'space_battle',
    SPACE_ASPHYXIATED = 'space_asphyxiated',
    BEHEADED = 'beheaded',
    STARVATION = 'starvation',
    QUARANTINE = 'quarantine',
    BLACK_BITE = 'black_bite',
    METAL_PLATE = 'metal_plate',
    ROCKETED = 'rocketed',
    BLED = 'bled',
    INFECTION = 'infection',
    MANKAROG = 'mankarog',
    PATROL_SHIP_EXPLOSION = 'patrol_ship_explosion',
    BABY_SKINNER_BITE = 'baby_skinner_bite',
    NO_INFIRMERIE = 'no_infirmerie',
}

export const SHIP_END_CAUSES: EndCauseEnum[] = [
    EndCauseEnum.SOL_RETURN,
    EndCauseEnum.SOL_RETURN_INFECTED,
    EndCauseEnum.EDEN,
    EndCauseEnum.EDEN_INFECTED,
    EndCauseEnum.DAEDALUS_DESTROYED,
    EndCauseEnum.KILLED_BY_NERON,
    EndCauseEnum.SUPER_NOVA
];

export const PLAYER_END_CAUSES: EndCauseEnum[] = Object.values(EndCauseEnum).filter(endCause => endCause !== EndCauseEnum.STILL_LIVING);

export type EndCauseConfigEntry = { img: string; icon: string; short_name: string; cardPosition: { x: number; y: number } };

export const EndCauseConfig: {[index: string]: EndCauseConfigEntry} = {
    [EndCauseEnum.EDEN]: { img: getImgUrl('ending-eden.png'), icon: getImgUrl('ui_icons/eden1.png'), short_name: 'theEnd.endCause.eden', cardPosition: { x: 66, y: 45 } },
    [EndCauseEnum.EDEN_INFECTED]: { img: getImgUrl('ending-eden-infected.png'), icon: getImgUrl('ui_icons/eden2.png'), short_name: 'theEnd.endCause.eden_infected', cardPosition: { x: 66, y: 45 } },
    [EndCauseEnum.KILLED_BY_NERON]: { img: getImgUrl('ending-neron.png'), icon: getImgUrl('status/berzerk.png'), short_name: 'theEnd.endCause.killed_by_neron', cardPosition: { x: 30, y: 150 } },
    [EndCauseEnum.SOL_RETURN]: { img: getImgUrl('ending-sol.png'), icon: getImgUrl('ui_icons/sol.png'), short_name: 'theEnd.endCause.sol_return', cardPosition: { x: 32, y: 230 } },
    [EndCauseEnum.SOL_RETURN_INFECTED]: { img: getImgUrl('ending-sol-infected.png'), icon: getImgUrl('ui_icons/planet.png'), short_name: 'theEnd.endCause.sol_return_infected', cardPosition: { x: 32, y: 230 } },
    [EndCauseEnum.DAEDALUS_DESTROYED]: { img: getImgUrl('ending-destroyed.png'), icon: getImgUrl('ui_icons/dead.png'), short_name: 'theEnd.endCause.destroyed', cardPosition: { x: 50, y: 140 } }
};

export function getEndCauseConfig(endCause: EndCauseEnum|null): EndCauseConfigEntry {
    if (endCause === null) {
        return EndCauseConfig[EndCauseEnum.DAEDALUS_DESTROYED];
    }
    return EndCauseConfig[endCause] ?? EndCauseConfig[EndCauseEnum.DAEDALUS_DESTROYED];
}
