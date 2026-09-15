import * as Phaser from "phaser";
import DaedalusScene from "@/game/scenes/daedalusScene";
import { CartesianCoordinates } from "@/game/types";
import { Equipment } from "@/entities/Equipment";
import store from "@/store";
import InteractObject, { InteractionInformation } from "@/game/objects/interactObject";
import IsometricGeom from "@/game/scenes/isometricGeom";
import mushTextureProperties from "@/game/tiled/mushTextureProperties";


export default class EquipmentObject extends InteractObject {
    public equipment: Equipment;
    private particles: Phaser.GameObjects.Particles.ParticleEmitter | null = null;

    constructor(
        scene: DaedalusScene,
        name: string,
        textureProperties: mushTextureProperties,
        cart_coords: CartesianCoordinates,
        iso_geom: IsometricGeom,
        equipment: Equipment,
        collides: boolean,
        group: Phaser.GameObjects.Group | null = null,
        interactionInformation: InteractionInformation | null = null
    )
    {
        super(scene, name, textureProperties, cart_coords, iso_geom, collides, group, interactionInformation);

        this.equipment = equipment;

        //If this is clicked then:
        this.on('pointerdown', (_pointer: Phaser.Input.Pointer, _localX: number, _localY: number, _event: Phaser.Types.Input.EventData) => {
            store.dispatch('room/selectTarget', { target: this.equipment });
        });

        this.handleBroken();

        // const graphics = this.scene.add.graphics();
        // graphics.lineStyle(5, 0xFFFFFF, 1.0);
        // graphics.fillStyle(0x00ff08, 0.5);
        // graphics.fillPoints(iso_geom.getCartesianPolygon().points, true);
    }

    updateEquipment(equipment: Equipment | null = null) {
        if (equipment !== null) {
            this.equipment = equipment;
        }

        this.handleBroken();
    }

    handleBroken(): void
    {
        if (this.equipment.isBroken && this.particles === null) {
            this.particles = this.scene.add.particles(0,0, 'base_textures', {
                frame: 'smoke_particle',
                lifespan: { min: 1000, max: 1200 },
                speed: { min: 10, max: 30 },
                angle: { min: 260, max: 280 },
                gravityY: 10,
                scale: { start: 0.5, end: 2, ease: 'Quad.easeIn' },
                alpha: { start: 0.5, end: 0, ease: 'Quad.easeIn' },
                tint: [ 0x666666, 0xFFFFFF, 0x10EEEEEE ],
                quantity: 1,
                frequency: 100000/(this.width * this.height),
                //@ts-ignore
                emitZone: { type: 'random', source: this.isoGeom }
            });
        } else if (this.particles !== null && !this.equipment.isBroken) {
            this.particles.destroy();
            this.particles = null;
        }

        if (this.particles !== null) {
            this.particles.setDepth(this.depth + 1);
        }
    }

    setHoveringOutline() {
        if (this.equipment.isBroken) {
            this.setPostPipeline('outline');
            const pipeline = this.postPipelines[0];
            //@ts-ignore
            pipeline.resetFromJSON({ thickness: 1, outlineColor: 0xff0000 });
        } else {
            super.setHoveringOutline();
        }
    }

    setSelectedOutline()
    {
        if (this.equipment.isBroken) {
            this.setPostPipeline('outline');
            const pipeline = this.postPipelines[0];
            //@ts-ignore
            pipeline.resetFromJSON({ thickness: 1, outlineColor: 0xff0000 });
        } else {
            super.setSelectedOutline();
        }
    }

    delete()
    {
        this.particles?.destroy();
        super.delete();
    }
}
