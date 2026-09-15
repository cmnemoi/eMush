import { Item, ItemData } from "@/entities/Item";
import { Door, DoorData } from "@/entities/Door";
import { Player, PlayerData } from "@/entities/Player";
import { Equipment, EquipmentData } from "@/entities/Equipment";
import { Status, StatusData } from "@/entities/Status";
import { Hunter } from "./Hunter";
import { Skin, SkinData } from "@/entities/Skin";

//@Hack: rooms that are handled by phaser and displayed with Phaser
export const PhaserRooms = [
    'medlab',
    'laboratory',
    'central_corridor',
    'front_storage',
    'front_corridor',
    'bravo_dorm',
    'alpha_dorm',
    'hydroponic_garden',
    'refectory',
    'center_alpha_storage',
    'center_bravo_storage',
    'rear_corridor',
    'nexus',
    'rear_alpha_storage',
    'rear_bravo_storage',
    'alpha_bay_2',
    'alpha_bay',
    'bravo_bay',
    'icarus_bay',
    'front_bravo_turret',
    'centre_bravo_turret',
    'rear_bravo_turret',
    'front_alpha_turret',
    'centre_alpha_turret',
    'rear_alpha_turret',
    'bridge',
    'engine_room',
    'patrol_ship_bravo_epicure',
    'patrol_ship_bravo_socrate',
    'patrol_ship_bravo_planton',
    'patrol_ship_alpha_jujube',
    'patrol_ship_alpha_tamarin',
    'patrol_ship_alpha_longane',
    'patrol_ship_alpha_2_wallis',
    'pasiphae'
];

type RoomData = {
    id: number;
    key: string;
    name: string;
    type: string;
    items: Array<ItemData>;
    doors: Array<DoorData>;
    players: Array<PlayerData>;
    equipments: Array<EquipmentData>;
    entities : Array<EquipmentData>;SkinData
    statuses: Array<StatusData>;
    skins: Array<SkinData>;
};

export class Room {
    public id: number|null;
    public key: string;
    public name?: string;
    public items: Array<Item>;
    public doors: Array<Door>;
    public statuses: Array<Status>;
    public equipments: Array<Equipment>;
    public entities: Array<Equipment>;
    public players: Array<Player>;
    public isOnFire: boolean;
    public type: string|null;
    public hunters: Array<Hunter>;
    public skins: Array<Skin>;

    constructor() {
        this.id = null;
        this.key = 'none';
        this.items = [];
        this.doors = [];
        this.equipments = [];
        this.entities = [];
        this.players = [];
        this.statuses = [];
        this.isOnFire = false;
        this.type = null;
        this.hunters = [];
        this.skins = [];
    }
    load(object: RoomData): Room {
        if (typeof object !== "undefined") {
            this.id = object.id;
            this.key = object.key;
            this.name = object.name;
            this.type = object.type;
            object.items.forEach((itemObject: ItemData) => {
                const item = (new Item).load(itemObject);
                this.items.push(item);
            });
            object.doors.forEach((doorObject: DoorData) => {
                const door = (new Door).load(doorObject);
                this.doors.push(door);
            });
            object.players.forEach((playerObject: PlayerData) => {
                const player = (new Player).load(playerObject);
                this.players.push(player);
            });

            object.equipments.forEach((equipmentObject: EquipmentData) => {
                const equipment = (new Equipment()).load(equipmentObject);
                this.equipments.push(equipment);
            });
            object.entities.forEach((equipmentObject:EquipmentData) => {
                const entity = (new Equipment()).load(equipmentObject);
                this.entities.push(entity);
            });
            object.statuses.forEach((statusObject:StatusData) => {
                const status = (new Status()).load(statusObject);
                this.statuses.push(status);

                if (status.key === 'fire') {
                    this.isOnFire = true;
                }
            });
            object.skins.forEach((skinObject : SkinData) => {
                const skin = (new Skin()).load(skinObject);
                this.skins.push(skin);
            });
        }
        return this;
    }
    jsonEncode(): string {
        return JSON.stringify(this);
    }
    decode(jsonString:string): Room {
        if (jsonString) {
            const object = JSON.parse(jsonString);
            this.load(object);
        }

        return this;
    }
}
