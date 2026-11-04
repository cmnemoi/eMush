import { getImgUrl } from "@/utils/getImgUrl";


export enum RandomElementEnum {
    D2 = 'd2',
    D4 = 'd4',
    D6 = 'd6',
    D8 = 'd8',
    D10 = 'd10',
    D12 = 'd12',
    D20 = 'd20',
    D100 = 'd100',
    LETTER = 'letter',
    CONSONANT = 'consonant',
    VOWEL = 'vowel',
    RPS = 'rps',
    CARD = 'card',
    CHARACTER = 'char'
}

export const RandomElementAliases: Record<string, string> = {};

export const RandomElementIcons: {[index: string]: Record<string, string>} = {
    [RandomElementEnum.D2]: { img: getImgUrl('comms/alt_d2.png'), max_height: "1.2em" },
    [RandomElementEnum.D4]: { img: getImgUrl('comms/d4.png'), max_height: "1.2em" },
    [RandomElementEnum.D6]: { img: getImgUrl('comms/d6.png'), max_height: "1.2em" },
    [RandomElementEnum.D8]: { img: getImgUrl('comms/d8.png'), max_height: "1.2em" },
    [RandomElementEnum.D10]: { img: getImgUrl('comms/d10.png'), max_height: "1.2em" },
    [RandomElementEnum.D12]: { img: getImgUrl('comms/d12.png'), max_height: "1.2em" },
    [RandomElementEnum.D20]: { img: getImgUrl('comms/d20.png'), max_height: "1.2em" },
    [RandomElementEnum.D100]: { img: getImgUrl('comms/d100.png'), max_height: "1.2em" },
    [RandomElementEnum.LETTER]: { img: getImgUrl('comms/letter.png'), max_height: "1.2em" },
    [RandomElementEnum.CONSONANT]: { img: getImgUrl('comms/consonant.png'), max_height: "1.2em" },
    [RandomElementEnum.VOWEL]: { img: getImgUrl('comms/vowel.png'), max_height: "1.2em" },
    [RandomElementEnum.RPS]: { img: getImgUrl('comms/rps.png'), max_height: "1.2em" },
    [RandomElementEnum.CARD]: { img: getImgUrl('comms/card.png'), max_height: "1.2em" },
    [RandomElementEnum.CHARACTER]: { img: getImgUrl('char/head/random.png'), max_height: "1.2em" }
};
