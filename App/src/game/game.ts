import Phaser from 'phaser';
import daedalusScene from "@/game/scenes/daedalusScene";
import { Player } from "@/entities/Player";
import PhaserNavMeshPlugin from "phaser-navmesh";

// Keep in sync with $breakpoint-mobile-l and $breakpoint-desktop-s in assets/scss/_mixins.scss
const BREAKPOINT_MOBILE_L = 425;
const BREAKPOINT_DESKTOP_S = 660;

const CANVAS_WIDTH = 424;

// Keep in sync with .ship-panel's max-height in ShipPanel.vue
const CANVAS_HEIGHT_DESKTOP = 460;
const CANVAS_HEIGHT_DESKTOP_S = 500;
const CANVAS_HEIGHT_MOBILE_L = 580;

function getViewportBelowQuery(breakpoint: number): MediaQueryList {
    return window.matchMedia(`screen and (max-width: ${breakpoint}px)`);
}

function isViewportBelow(breakpoint: number): boolean {
    return getViewportBelowQuery(breakpoint).matches;
}

/**
 * Calls `callback` whenever the viewport crosses a breakpoint changing the canvas height.
 * @returns A function removing the listeners.
 */
function onCanvasHeightChange(callback: () => void): () => void {
    const queries = [BREAKPOINT_MOBILE_L, BREAKPOINT_DESKTOP_S].map(getViewportBelowQuery);
    for (const query of queries) {
        query.addEventListener('change', callback);
    }

    return () => {
        for (const query of queries) {
            query.removeEventListener('change', callback);
        }
    };
}

/** The canvas height is chosen once at launch: Phaser does not resize the scene on breakpoint changes. */
function getCanvasHeight(): number {
    if (isViewportBelow(BREAKPOINT_MOBILE_L)) {
        return CANVAS_HEIGHT_MOBILE_L;
    }
    if (isViewportBelow(BREAKPOINT_DESKTOP_S)) {
        return CANVAS_HEIGHT_DESKTOP_S;
    }
    return CANVAS_HEIGHT_DESKTOP;
}

function launch(containerId: string | HTMLElement, player: Player): Phaser.Game {
    const game = new Phaser.Game({
        type: Phaser.WEBGL,
        width: CANVAS_WIDTH,
        height: getCanvasHeight(),
        backgroundColor: '#2d2d2d',
        parent: containerId,
        pixelArt: true,
        roundPixels: true,
        render: {
            antialias: false,
            powerPreference: 'low-power',
            failIfMajorPerformanceCaveat: false,
            premultipliedAlpha: false,
            transparent: false,
            clearBeforeRender: true
        },
        fps: {
            target: 60,
            min: 30,
            smoothStep: true,
            panicMax: 10,
            forceSetTimeOut: false
        },
        plugins: {
            scene: [
                {
                    key: "PhaserNavMeshPlugin", // Key to store the plugin class under in cache
                    plugin: PhaserNavMeshPlugin, // Class that constructs plugins
                    mapping: "navMeshPlugin", // Property mapping to use for the scene, e.g. this.navMeshPlugin
                    start: true
                }
            ]
        },
        scene: [new daedalusScene(player)],
        physics: {
            default: 'arcade',
            arcade: {
                debug: false,
                fps: 60
            }
        }
    });

    return game;
}


export default launch;
export { launch, onCanvasHeightChange };
