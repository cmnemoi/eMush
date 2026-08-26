import { Character } from "@/entities/Character";
import { StatisticGain } from "@/entities/StatisticGain";
import { toArray } from "@/utils/toArray";
import {EndCauseEnum} from "@/enums/endcause.enum";
import {getImgUrl} from "@/utils/getImgUrl";

type DeadPlayerInfoData = {
    id?: number;
    deathDay?: integer;
    deathCycle?: integer;
    likes?: integer;
    isMush?: boolean;
    endCause?: { key?: string; name?: string; shortName?: string; description?: string };
    character?: { key?: string; value?: string };
    players?: Array<Parameters<DeadPlayerInfo["load"]>[0]>;
    triumphGains?: Array<string> | Record<string, string>;
    playerHighlights?: string[];
    statisticGains?: Array<StatisticGain> | Record<string, StatisticGain>;
};

export class DeadPlayerInfo {
    public id!: number;
    public character!: Character;
    public deathDay: integer|null;
    public deathCycle: integer|null;
    public endCauseKey!: EndCauseEnum;
    public endCauseShortName!: string;
    public endCauseName!: string;
    public endCauseDescription!: string;
    public likes: integer;
    public isMush: boolean;
    public triumphGains: string[] = [];
    public playerHighlights: string[] = [];
    public statisticGains: StatisticGain[] = [];
    public players: Array<DeadPlayerInfo>;

    constructor() {
        this.character = new Character();
        this.deathDay = null;
        this.deathCycle = null;
        this.likes = 0;
        this.isMush = false;
        this.players = [];
    }

    load(object : DeadPlayerInfoData): DeadPlayerInfo {
        if (typeof object !== "undefined") {
            this.id = object.id;
            this.deathDay = object.deathDay;
            this.deathCycle = object.deathCycle;
            this.likes = object.likes ?? 0;
            this.isMush = object.isMush ?? false;

            if (typeof object.endCause !== "undefined") {
                this.endCauseKey = object.endCause['key'] as EndCauseEnum;
                this.endCauseName = object.endCause['name'];
                this.endCauseShortName = object.endCause['shortName'];
                this.endCauseDescription = object.endCause['description'];
            }

            if (typeof object.character !== "undefined") {
                this.character.key = object.character['key'];
                this.character.name = object.character['value'];
            }

            if (typeof object.players !== 'undefined') {
                object.players.forEach((deadPlayerObject: Parameters<DeadPlayerInfo["load"]>[0]) => {
                    const deadPlayer = (new DeadPlayerInfo()).load(deadPlayerObject);
                    this.players.push(deadPlayer);
                });
            }

            if (object.triumphGains) {
                toArray(object.triumphGains).forEach((triumphGainObject: string) => {
                    this.triumphGains.push(triumphGainObject);
                });
            }

            this.playerHighlights = object.playerHighlights;

            if (object.statisticGains) {
                toArray(object.statisticGains).forEach((statisticGainObject: StatisticGain) => {
                    this.statisticGains.push(statisticGainObject);
                });
            }
        }
        return this;
    }

    jsonEncode(): string {
        return JSON.stringify(this);
    }

    decode(jsonString: string): DeadPlayerInfo {
        if (jsonString) {
            const object = JSON.parse(jsonString);
            this.load(object);
        }

        return this;
    }

    hasGoodEndCause(isMush: boolean): boolean {
        if (isMush) {
            return [EndCauseEnum.SOL_RETURN_INFECTED, EndCauseEnum.EDEN_INFECTED].includes(this.endCauseKey);
        }
        return [EndCauseEnum.SOL_RETURN, EndCauseEnum.EDEN].includes(this.endCauseKey);
    }

    isStillAlive(): boolean {
        return this.endCauseKey === EndCauseEnum.STILL_LIVING;
    }

    getEndCauseIcon(): string {
        if (this.isStillAlive()) {
            return getImgUrl('in_game.png');
        }
        if (this.isMush && this.hasGoodEndCause(this.isMush)) {
            return getImgUrl('status/berzerk.png');
        }
        if (this.hasGoodEndCause(this.isMush)) {
            return getImgUrl('ready.png');
        }
        return getImgUrl('ui_icons/dead.png');
    }
}
