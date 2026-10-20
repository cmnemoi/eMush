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
};

export class Message {
    public id!: number;
    public message : string;
    public character : Character;
    public children : Array<Message>;
    public date : string|null;
    public isUnread!: boolean;
    public isHidden = false;
    public nbChildrenToDisplay = 2;
    public isModeration = false;
    public isGhost = false;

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
            object.child.forEach((childMessageData: Parameters<Message["load"]>[0]) => {
                const childMessage = (new Message()).load(childMessageData);
                this.children.push(childMessage);
            });
            this.hideFirstChildren();
            this.date = object.date;
            this.isUnread = object.isUnread;
            this.isModeration = object.isModeration;
            this.isGhost = object.isGhost;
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
    getHiddenChildrenCount(): number {
        return this.children.length - this.nbChildrenToDisplay;
    }
    getChildrenToToggle(): Array<Message> {
        return this.children.slice(0, -this.nbChildrenToDisplay);
    }
    getFirstUnreadChild(): Message|null {
        return this.children.find(child => child.isUnread && !child.isHidden) ?? null;
    }
    getLastChild(): Message|null {
        return this.children[this.children.length - 1] ?? null;
    }
    hasChildrenToDisplay(): boolean {
        return this.children.length > this.nbChildrenToDisplay;
    }
    isFirstChildHidden(): boolean {
        return this.children[0].isHidden;
    }
    toggle(): void {
        this.isHidden = !this.isHidden;
    }
    toggleChildren(): void {
        this.getChildrenToToggle().forEach(child => {
            child.toggle();
        });
    }
    read(): void {
        this.isUnread = false;
    }
    readWithChildren(): void {
        this.read();
        this.children.forEach((child: Message) => { child.read(); });
    }
    private hideFirstChildren(): void {
        this.children.slice(0, -this.nbChildrenToDisplay).forEach(child => {
            child.isHidden = true;
        });
    }
}
