import { Character } from "@/entities/Character";

type MessageData = {
    id?: number;
    message?: string;
    character?: Parameters<Character["load"]>[0];
    child: Array<Parameters<Message["load"]>[0]>;
    date?: string;
    isUnread?: boolean;
    isModeration?: boolean;
    isGhost?: boolean;
    numberOfChildren?: number;
    parentId?: number;
};

const DEFAULT_CHILDREN_TO_DISPLAY  = 2;

export class Message {
    public id!: number;
    public message : string;
    public character : Character;
    public children : Array<Message>;
    public date : string|null;
    public isUnread!: boolean;
    public isModeration = false;
    public isGhost = false;
    public isOpen = false;
    public numberOfChildren! : number;

    constructor() {
        this.message = "";
        this.character = new Character();
        this.children = [];
        this.date = null;
    }

    load(object: MessageData): Message {
        if (typeof object !== "undefined") {
            this.id = object.id;
            this.message = object.message;
            this.character = this.character.load(object.character);
            this.children = [];
            if(object.child){
            object.child.forEach((childMessageData: Parameters<Message["load"]>[0]) => {
                const childMessage = (new Message()).load(childMessageData);
                this.children.push(childMessage);
            });}
            this.date = object.date;
            this.isUnread = object.isUnread;
            this.isModeration = object.isModeration;
            this.isGhost = object.isGhost;
            this.numberOfChildren = object.numberOfChildren;
        }
        return this;
    }
    jsonEncode(): string {
        return JSON.stringify(this);
    }
    decode(jsonString: string): Message {
        if (jsonString) {
            const object = JSON.parse(jsonString);
            this.load(object);
        }

        return this;
    }
    getAdditionalChildrenCount(): number {
        return this.numberOfChildren - DEFAULT_CHILDREN_TO_DISPLAY ;
    }
    getFirstUnreadChild(): Message|null {
        return this.children.find(child => child.isUnread) ?? null;
    }
    getLastChild(): Message|null {
        return this.children[this.children.length - 1] ?? null;
    }
    hasChildrenToDisplay(): boolean {
        return this.numberOfChildren > DEFAULT_CHILDREN_TO_DISPLAY ;
    }
    toggleChildren(): void {
        this.isOpen = !this.isOpen;
    }
    read(): void {
        this.isUnread = false;
    }
    readWithChildren(): void {
        this.read();
        this.children.forEach((child: Message) => { child.read(); });
    }
    getChildren(): Message[] {
        return this.isOpen? this.children : this.children.slice(this.children.length - DEFAULT_CHILDREN_TO_DISPLAY);
    }
}
