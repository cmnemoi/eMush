export type StatusData = {
    id?: number;
    key?: string;
    name?: string;
    charge?: number;
    description?: string;
    isPrivate?: boolean;
    target?: { "key" : string, "id" : number } | null;
    type?: string;
    medicated?: boolean;
};

export class Status {
    public id! : number;
    public key! : string;
    public name : string|null;
    public charge : number|null;
    public description : string|null;
    public isPrivate : boolean|null;
    public target : { "key" : string, "id" : number } | null;
    public diseaseType : string | null;
    public isMedicated! : boolean;

    constructor() {
        this.name = null;
        this.charge = null;
        this.description = null;
        this.isPrivate = null;
        this.target = null;
        this.diseaseType = null;
        this.isMedicated = false;
    }

    load(object: StatusData): Status {
        if (typeof object !== "undefined") {
            this.id = object.id;
            this.key = object.key;
            this.name = object.name;
            this.charge = object.charge;
            this.description = object.description;
            this.isPrivate = object.isPrivate;
            this.target = object.target;

            if (object.hasOwnProperty('type')) {
                this.diseaseType = object.type;
            }
            if (object.hasOwnProperty('medicated')) {
                this.isMedicated = object.medicated;
            }
        }
        return this;
    }
    jsonEncode(): string {
        return JSON.stringify(this);
    }
    decode(jsonString: string): Status {
        if (jsonString) {
            const object = JSON.parse(jsonString);
            this.load(object);
        }

        return this;
    }
}
