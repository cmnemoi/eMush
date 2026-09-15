import Phaser from "phaser";
import { Skin } from "@/entities/Skin";
import { skinMap, FrameTransformation, SkinInfo, SkinEnum } from "../../../public/phaser/skin.enum";

export default class mushTextureProperties {
    public textureName: string;
    public frameKey: string;
    public frameNumber: number;
    public isAnimated: boolean;
    public frames: number[];
    public frameRate: number;
    public replayDelay: number;
    public isDisplayed: boolean;

    constructor() {
        this.textureName = '';
        this.frameKey = '';
        this.frameNumber = 0;
        this.isAnimated = false;

        this.frameRate = 0;
        this.replayDelay = 0;
        this.frames = [];
        this.isDisplayed = true;
    }

    setTexturesProperties(
        tiledObj: Phaser.Types.Tilemaps.TiledObject,
        tileset: Phaser.Tilemaps.Tileset,
        skinName: string
    )
    {
        if (tiledObj.gid === undefined){
            throw new Error(tiledObj.name + "gid is not defined");
        }
        this.frameNumber = tiledObj.gid - tileset.firstgid;

        const tileData: { [index: string]: any }  = tileset.tileData; //eslint-disable-line
        const tileAnimation = tileData[this.frameNumber];

        this.setTextureName(tiledObj);

        this.frameKey = tiledObj.name;

        if (tileAnimation === undefined) {
            this.isAnimated = false;
        } else {
            this.isAnimated = true;

            const animation = tileAnimation.animation;
            this.generateFramesFromAnimation(animation);
        }
        if (skinName !== '') {
            this.isDisplayed = false;
        }
    }

    getStaticFrameKey(): string
    {
        return this.frameKey + "-" + this.frameNumber.toString();
    }


    generateFramesFromAnimation(animation: Array<{ duration: number, tileid: number }>): void
    {
        const animationLength = animation.length;
        const frameDuration = animation[0].duration;
        this.frameRate = 1000/frameDuration;
        for (let i = 0; i < animationLength; i++) {
            const currentFrame = animation[i];
            this.frames[i] = currentFrame.tileid;
        }
        this.replayDelay = animation[animationLength-1].duration - frameDuration;
    }
    addSkin(skin: Skin, objectSkinName: string): void
    {
        const skinName =  skin.skinName;

        if (skinName === null) {
            return;
        }

        const skinInfo = skinMap[skinName];
        if (skinInfo === undefined) {
            return;
        }

        const type = skinInfo.type;
        switch (type) {
        case SkinEnum.TYPE_REPLACE:
        case SkinEnum.TYPE_HIDE:
            this.replaceTexture(skinInfo);
            return;
        case SkinEnum.TYPE_SHOW:
            // does the skin apply to this asset ?
            if (objectSkinName === skinName) {
                this.isDisplayed = true;
            }
            return;
        }
    }

    getSkinTransformation(skinInfo: SkinInfo): FrameTransformation
    {
        return skinInfo.frameChanges[this.frameKey];
    }

    replaceTexture(skinInfo: SkinInfo): void
    {
        const newFrame = this.getSkinTransformation(skinInfo);
        if (newFrame === undefined) {
            return;
        }

        if (skinInfo.type === SkinEnum.TYPE_HIDE) {
            this.isDisplayed = false;
            return;
        }

        this.frameKey = newFrame.newFrame;

        const newAnimation = newFrame.animationChange;
        if (!newAnimation) {
            return;
        } else {
            this.isAnimated = true;
            this.generateFramesFromAnimation(newAnimation);
        }
    }

    setTextureName(tiledObj: Phaser.Types.Tilemaps.TiledObject)
    {
        switch (tiledObj.type) {
        case 'shelf':
        case 'door':
        case 'door_ground':
            this.textureName = 'base_textures';
            break;
        case 'decoration':
        case 'interact':
        case 'equipment':
        case 'patrol_ship':
            this.textureName = 'equipments';
            break;
        default:
            throw new Error(tiledObj.type + " type does not exist for this tiled object: " + tiledObj.name);
        }
    }

    setCharacterTexture(characterKey: string)
    {
        this.textureName = 'characters';
        this.frameKey = characterKey;
    }
}
