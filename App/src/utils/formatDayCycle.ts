import { translate } from "@/utils/i18n";

/**
 * Format an in-game date, e.g. "Day 3 - Cycle 5", or "3 - 5" when short.
 *
 * A falsy value on either day or cycle will return "-" instead.
 */
export function formatDayCycle(day: number | null | undefined, cycle: number | null | undefined, short = false): string {
    if (!day || !cycle) {
        return '-';
    }

    if (short) {
        return `${day} - ${cycle}`;
    }

    return `${translate('game.communications.day')} ${day} - ${translate('game.communications.cycle')} ${cycle}`;
}
