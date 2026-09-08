import { EndCauseEnum } from "@/enums/endcause.enum";
import { getImgUrl } from "@/utils/getImgUrl";

export function hasGoodEndCause(endCause: EndCauseEnum | string | null, isMush: boolean): boolean {
    if (isMush) {
        return [EndCauseEnum.SOL_RETURN_INFECTED, EndCauseEnum.EDEN_INFECTED, EndCauseEnum.KILLED_BY_NERON].includes(endCause as EndCauseEnum);
    }
    return [EndCauseEnum.SOL_RETURN, EndCauseEnum.EDEN].includes(endCause as EndCauseEnum);
}

export function getEndCauseIcon(endCause: EndCauseEnum | string | null, isMush: boolean, isStillAlive = false): string {
    if (isStillAlive) {
        return getImgUrl('in_game.png');
    }
    if (hasGoodEndCause(endCause, isMush)) {
        if (isMush ) {
            return getImgUrl('status/berzerk.png');
        }
        return getImgUrl('ready.png');
    }
    return getImgUrl('ui_icons/dead.png');
}
