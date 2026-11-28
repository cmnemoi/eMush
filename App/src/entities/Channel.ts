import { ChannelParticipant, ChannelParticipantData } from "./ChannelParticipant";
import { ChannelType } from "@/enums/communication.enum";

export type ChannelScope = "public" | "mush" | "private";

export type CommanderMission = {
    id: number,
    commander: {id: number, key: string, name: string},
    mission: string,
    date: string,
    isPending: boolean,
    isCompleted: boolean,
    isUnread: boolean,
};

export type ComManagerAnnouncement = {
    title: string,
    element: ComManagerAnnouncementElement,
};

export type ComManagerAnnouncementElement = {
    id: number,
    comManager: {id: number, key: string, name: string},
    announcement: string,
    date: string,
};

export type Tip = {
    title: string,
    elements : string[],
    type : string
};

type Objectives = {
    teamObjectives: {
        title: string;
        elements: string[];
        tutorial?: {
            title: string;
            link: string;
        }
    };
    characterObjectives: {
        title: string;
        elements: string[];
        tutorial: {
            title: string;
            link: string;
        }
    };
    externalResources: {
        title: string;
        elements: Array<{ text: string, link?: string }>;
    };
    missions: {
        title: string;
        elements: CommanderMission[];
        buttons: {
            accept: string;
        }
    };
    announcement: {
        title: string;
        element: ComManagerAnnouncement;
    }
}

export type Missions = Objectives['missions'];
export type Announcement = Objectives['announcement'];
export type TeamObjectives = Objectives['teamObjectives'];
export type CharacterObjectives = Objectives['characterObjectives'];
export type ExternalResources = Objectives['externalResources'];

type ChannelData = {
    id?: number;
    createdAt?: string;
    scope?: ChannelType;
    newMessageAllowed?: boolean;
    piratedPlayer?: number | null;
    participants?: ChannelParticipantData[];
    name?: string;
    description?: string;
    numberOfNewMessages?: integer;
    objectives?: Objectives;
    flashing?: boolean;
    tips?: Tip[];
};

export class Channel {

    static get MESSAGE_LIMIT() {
        return 20;
    }

    static lastReferenceId: number = 0;

    public id!: number;
    public referenceId!: number;
    public createdAt!: Date;
    public scope!: ChannelType;
    public participants: Array<ChannelParticipant>;
    public newMessageAllowed = false;
    public piratedPlayer: number | null = null;
    public name!: string;
    public description!: string;
    public numberOfNewMessages!: integer;
    public objectives?: Objectives;
    public flashing!: boolean;
    public tips : Tip[];

    constructor() {
        this.participants = [];
        this.tips = [];
    }

    load(object : ChannelData) : Channel {
        if (object) {
            this.id = object.id;
            this.createdAt = new Date(object.createdAt);
            this.scope = object.scope;
            this.newMessageAllowed = object.newMessageAllowed;
            this.piratedPlayer = object.piratedPlayer;
            if (object.participants) {
                object.participants.forEach((itemObject) => {
                    const participant = (new ChannelParticipant()).load(itemObject);
                    this.participants.push(participant);
                });
            }

            this.name = object.name;
            this.description = object.description;
            this.numberOfNewMessages = object.numberOfNewMessages;
            this.objectives = object.objectives;
            this.flashing = object.flashing;

            if(object.tips){
                this.tips = object.tips;
            }
        }

        Channel.lastReferenceId += 1;
        this.referenceId = Channel.lastReferenceId;

        return this;
    }
    jsonEncode() : string {
        return JSON.stringify(this);
    }
    decode(jsonString : string) : Channel {
        if (jsonString) {
            const object = JSON.parse(jsonString);
            this.id = object.id;
            this.scope = object.scope;
            this.participants = object.participants;
            this.name = object.name;
            this.description = object.description;
            this.numberOfNewMessages = object.numberOfNewMessages;
            this.tips = object.tips;
        }

        return this;
    }

    getParticipant(key: string): ChannelParticipant | undefined {
        return this.participants.find((element: ChannelParticipant) => element.character !== null && element.character.key === key);
    }

    isChannelWithPagination(): boolean {
        return [ChannelType.PUBLIC, ChannelType.PRIVATE].includes(this.scope);
    }

    isFavorite(): boolean {
        return this.scope === ChannelType.FAVORITES;
    }

    isTipsChannel(): boolean {
        return this.scope === ChannelType.TIPS;
    }

    isNotTipsChannel(): boolean {
        return this.isTipsChannel() === false;
    }

    supportsReplies(): boolean {
        return [ChannelType.PUBLIC, ChannelType.FAVORITES].includes(this.scope);
    }

    supportsFavorite(): boolean {
        return [ChannelType.PUBLIC, ChannelType.FAVORITES].includes(this.scope);
    }
}
