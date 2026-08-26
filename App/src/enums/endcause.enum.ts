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

export const EndCauseConfig: {[index: string]: {img: string; short_name: string;}} = {
    [EndCauseEnum.EDEN]: { img: getImgUrl('ending-eden.png'), short_name: 'theEnd.endCause.eden' },
    [EndCauseEnum.EDEN_INFECTED]: { img: getImgUrl('ending-eden-infected.png'), short_name: 'theEnd.endCause.eden_infected' },
    [EndCauseEnum.KILLED_BY_NERON]: { img: getImgUrl('ending-neron.png'), short_name: 'theEnd.endCause.killed_by_neron' },
    [EndCauseEnum.SOL_RETURN]: { img: getImgUrl('ending-sol.png'), short_name: 'theEnd.endCause.sol_return' },
    [EndCauseEnum.SOL_RETURN_INFECTED]: { img: getImgUrl('ending-sol-infected.png'), short_name: 'theEnd.endCause.sol_return_infected' },
    [EndCauseEnum.DAEDALUS_DESTROYED]: { img: getImgUrl('ending-destroyed.png'), short_name: 'theEnd.endCause.destroyed' }
};

export function getEndCauseConfig(endCause: EndCauseEnum|null): {img: string; short_name: string} {
    if (endCause === null) {
        return EndCauseConfig[EndCauseEnum.DAEDALUS_DESTROYED];
    }
    return EndCauseConfig[endCause] ?? EndCauseConfig[EndCauseEnum.DAEDALUS_DESTROYED];
}
