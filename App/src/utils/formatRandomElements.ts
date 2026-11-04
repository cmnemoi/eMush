import { RandomElementEnum, RandomElementIcons } from "@/enums/emotes/randomElements.enum";
import { CharacterInfos, characterEnum } from "@/enums/character";

export type Translator = (key: string, params?: Record<string, unknown>) => string;
type RandomElementRenderer = (element: RandomElementEnum, value: string | undefined) => string;

const UNKNOWN_VALUE = '???';
const TRANSLATION_PREFIX = 'game.communications.randomElements';

/**
 * Render random elements (e.g. `{d6}` or `{d6:4}`) of an already sanitized HTML text.
 *
 * Values are trusted as they are rolled by the server when the message is sent.
 * They are matched regardless of case though, as messages of deaf players are uppercased by the server.
 *
 * Must be applied after the sanitization so players cannot forge a random element by typing its HTML.
 * HTML tags are matched first so random elements inside attributes (e.g. a link's href) are left untouched.
 */
export function formatRandomElements(html: string, translate: Translator): string {
    return replaceRandomElements(html, (element, value) => renderRolledRandomElement(element, value, translate));
}

/**
 * Render random elements of a message not sent yet, always as unknown:
 * the server rolls them again on sending, so a value typed by the player (e.g. `{d6:6}`) is meaningless.
 */
export function formatRandomElementsPreview(html: string): string {
    return replaceRandomElements(html, renderUnknownRandomElement);
}

function replaceRandomElements(html: string, render: RandomElementRenderer): string {
    return html.replace(
        randomElementOutsideOfTagsRegex(),
        (match: string, element?: string, value?: string) => element ? render(toRandomElement(element), value) : match
    );
}

function toRandomElement(element: string): RandomElementEnum {
    return element.toLowerCase() as RandomElementEnum;
}

function randomElementOutsideOfTagsRegex(): RegExp {
    const elements = Object.values(RandomElementEnum).join('|');

    return new RegExp(String.raw`<[^>]*>|\{(${elements})(?::([^{}<>]*))?\}`, 'gi');
}

function renderRolledRandomElement(element: RandomElementEnum, value: string | undefined, translate: Translator): string {
    if (!isDisplayableValue(element, value)) {
        return renderUnknownRandomElement(element);
    }

    return renderRandomElement(element, rolledRandomElementIcon(element, value), translateValue(element, value, translate));
}

/**
 * A rolled character must also be known by the front, otherwise neither its head nor its name can be displayed.
 */
function isDisplayableValue(element: RandomElementEnum, value: string | undefined): value is string {
    if (!value) {
        return false;
    }

    return element !== RandomElementEnum.CHARACTER || findCharacter(value) !== undefined;
}

function findCharacter(value: string): CharacterInfos | undefined {
    return characterEnum[value.toLowerCase()];
}

function renderUnknownRandomElement(element: RandomElementEnum): string {
    return renderRandomElement(element, RandomElementIcons[element].img, UNKNOWN_VALUE);
}

function rolledRandomElementIcon(element: RandomElementEnum, value: string): string {
    const defaultIcon = RandomElementIcons[element].img;

    return element === RandomElementEnum.CHARACTER ? findCharacter(value)?.head ?? defaultIcon : defaultIcon;
}

function renderRandomElement(element: RandomElementEnum, icon: string, label: string): string {
    return `<span class="random-element"><img src="${icon}" alt="${element}">${label}</span>`;
}

function translateValue(element: RandomElementEnum, value: string, translate: Translator): string {
    switch (element) {
    case RandomElementEnum.D2:
    case RandomElementEnum.RPS:
        return translate(`${TRANSLATION_PREFIX}.${element}.${value.toLowerCase()}`);
    case RandomElementEnum.CARD:
        return translateCard(value.toLowerCase(), translate);
    case RandomElementEnum.CHARACTER:
        return findCharacter(value)?.name ?? value;
    default:
        return value;
    }
}

function translateCard(card: string, translate: Translator): string {
    const [rank, suit] = card.split('_');

    return translate(`${TRANSLATION_PREFIX}.card`, {
        rank: translateCardRank(rank, translate),
        suit: translate(`${TRANSLATION_PREFIX}.cardSuits.${suit}`)
    });
}

function translateCardRank(rank: string, translate: Translator): string {
    return isNaN(Number(rank)) ? translate(`${TRANSLATION_PREFIX}.cardRanks.${rank}`) : rank;
}
