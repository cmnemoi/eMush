import { ShipHighlightEnum } from "@/enums/ship_highlight.enum";

export type ShipHighlight = {
    key: ShipHighlightEnum;
    count: integer | null;
};

export type ShipHistoryEntry = {
    character: string;
    dayDeath: integer;
    cycleDeath: integer;
    highlights: ShipHighlight[];
    triumph: `${integer} :triumph:` | `${integer} :triumph_mush:`;
    endCause: string;
    endCauseKey: string;
    shipEndDay: integer;
    shipEndCycle: integer;
    shipEndCauseKey: string;
    isMush: boolean;
    daedalusId: integer;
};

export type ShipHistory = {
    data: ShipHistoryEntry[];
    totalItems: integer;
};

export type CharacterSkillPicks = {
    key: string;
    name: string;
    count: integer;
};

export type CharacterActivity = {
    character: string;
    cycles: integer;
    ships: integer;
    skills: CharacterSkillPicks[];
};

export type User = {
    id: integer;
    userId: string;
    username: string;
    likeToBeMush: boolean|null;
}
