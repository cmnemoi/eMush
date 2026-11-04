import { describe, it, expect } from 'vitest';
import { formatRandomElements, formatRandomElementsPreview, Translator } from './formatRandomElements';
import { characterEnum } from '@/enums/character';
import { RandomElementEnum, RandomElementIcons } from '@/enums/emotes/randomElements.enum';

const translations: Record<string, string> = {
    'game.communications.randomElements.d2.heads': 'Face',
    'game.communications.randomElements.rps.scissors': 'Ciseaux',
    'game.communications.randomElements.card': '{rank} de {suit}',
    'game.communications.randomElements.cardRanks.ace': 'As',
    'game.communications.randomElements.cardSuits.spades': 'Pique',
    'game.communications.randomElements.cardSuits.hearts': 'Coeur'
};

const fakeTranslate: Translator = (key, params = {}) => Object.entries(params).reduce(
    (translation, [name, value]) => translation.replace(`{${name}}`, String(value)),
    translations[key] ?? key
);

function format(html: string): string {
    return formatRandomElements(html, fakeTranslate).replace(/<img[^>]*>/g, '<img/>');
}

describe('formatRandomElements', () => {
    it('should display an unrolled random element as unknown', () => {
        const result = format('I roll {d6}');

        expect(result).toBe('I roll <span class="random-element"><img/>???</span>');
    });

    it('should display the rolled value of a die', () => {
        const result = format('I roll {d20:17}');

        expect(result).toBe('I roll <span class="random-element"><img/>17</span>');
    });

    it('should display the rolled letter', () => {
        const result = format('{vowel:E}');

        expect(result).toBe('<span class="random-element"><img/>E</span>');
    });

    it('should translate d2 and rock-paper-scissors values', () => {
        const result = format('{d2:heads} {rps:scissors}');

        expect(result).toBe('<span class="random-element"><img/>Face</span> <span class="random-element"><img/>Ciseaux</span>');
    });

    it('should translate face and number cards', () => {
        const result = format('{card:ace_spades} {card:9_hearts}');

        expect(result).toBe('<span class="random-element"><img/>As de Pique</span> <span class="random-element"><img/>9 de Coeur</span>');
    });

    it('should display the picked character name', () => {
        const result = format('{char:kuan_ti} {char:chun}');

        expect(result).toBe('<span class="random-element"><img/>Kuan Ti</span> <span class="random-element"><img/>Chun</span>');
    });

    it('should display the head of the picked character as icon', () => {
        const result = formatRandomElements('{char:chun}', fakeTranslate);

        expect(result).toContain(`src="${characterEnum.chun.head}"`);
    });

    it('should display the default character icon while no character is picked', () => {
        const result = formatRandomElements('{char}', fakeTranslate);

        expect(result).toContain(`src="${RandomElementIcons[RandomElementEnum.CHARACTER].img}"`);
    });

    it('should display characters unknown to the front as unknown', () => {
        const result = format('{char:banana}');

        expect(result).toBe('<span class="random-element"><img/>???</span>');
    });

    it('should display the default character icon for characters unknown to the front', () => {
        const result = formatRandomElements('{char:banana}', fakeTranslate);

        expect(result).toContain(`src="${RandomElementIcons[RandomElementEnum.CHARACTER].img}"`);
    });

    it('should ignore case, as messages from deaf players are uppercased', () => {
        const result = format('{D6:4} {D2:HEADS} {CARD:ACE_SPADES} {LETTER:B} {CHAR:CHUN}');

        expect(result).toBe('<span class="random-element"><img/>4</span> <span class="random-element"><img/>Face</span> <span class="random-element"><img/>As de Pique</span> <span class="random-element"><img/>B</span> <span class="random-element"><img/>Chun</span>');
    });

    it('should display the head of the picked character as icon regardless of case', () => {
        const result = formatRandomElements('{CHAR:CHUN}', fakeTranslate);

        expect(result).toContain(`src="${characterEnum.chun.head}"`);
    });

    it('should display empty values as unknown', () => {
        const result = format('{d6:}');

        expect(result).toBe('<span class="random-element"><img/>???</span>');
    });

    it('should leave unknown elements untouched', () => {
        const text = '{d7} {unknown} {d6';

        const result = format(text);

        expect(result).toBe(text);
    });

    it('should not replace random elements inside HTML tags', () => {
        const html = "<a href='https://gitlab.com/{d6}'>{d6:3}</a>";

        const result = format(html);

        expect(result).toBe("<a href='https://gitlab.com/{d6}'><span class=\"random-element\"><img/>3</span></a>");
    });
});

describe('formatRandomElementsPreview', () => {
    it('should display random elements as unknown, even with a value typed by the player', () => {
        const result = formatRandomElementsPreview('{d6} {d6:6} {card:ace_spades}').replace(/<img[^>]*>/g, '<img/>');

        expect(result).toBe('<span class="random-element"><img/>???</span> <span class="random-element"><img/>???</span> <span class="random-element"><img/>???</span>');
    });

    it('should display the default character icon, even with a character typed by the player', () => {
        const result = formatRandomElementsPreview('{char:chun}');

        expect(result).toContain(`src="${RandomElementIcons[RandomElementEnum.CHARACTER].img}"`);
    });
});
