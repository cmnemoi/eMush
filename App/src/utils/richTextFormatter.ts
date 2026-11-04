import { FormattingType } from "@/components/Game/Communications/Messages/RichTextEditor/RichTextEditorConfig";
import { RandomElementEnum } from "@/enums/emotes/randomElements.enum";

export interface TextSelection {
    start: number;
    end: number;
}

export interface FormatOperationResult {
    newFullText: string;
    modifiedPart: string;
}

export function cleanExistingFormatting(text: string): string {
    let cleanedText = text;
    let previousText = '';

    const patterns = [
        /\*+(.*?)\*+/g,     // bolditalic or bold or italic
        /~~(.*?)~~/g       // strike
    ];

    do {
        previousText = cleanedText;
        for (const pattern of patterns) {
            cleanedText = cleanedText.replace(pattern, '$1');
        }
    } while (cleanedText !== previousText);

    cleanedText = cleanedText.replace(/(^[*~]+|[*~]+$)/g, '');

    return cleanedText;
}

export function applyFormattingForType(text: string, type: FormattingType): string {
    switch (type) {
    case 'bold':
        return `**${text}**`;
    case 'italic':
        return `*${text}*`;
    case 'bolditalic':
        return `***${text}***`;
    case 'strike':
        return `~~${text}~~`;
    default:
        return text;
    }
}

export function getFormattingLengthForType(type: FormattingType): number {
    switch (type) {
    case 'bold':
        return 2;
    case 'italic':
        return 1;
    case 'bolditalic':
        return 3;
    case 'strike':
        return 2;
    default:
        return 0;
    }
}

export function formatEmote(emote: string): string {
    return `:${emote}:`;
}

/**
 * Characters get a new identifier (e.g. `{char:3}`), so the player can copy it to reuse the same character in the text.
 */
export function formatRandomElement(randomElement: string, text: string): string {
    if (randomElement === RandomElementEnum.CHARACTER) {
        return `{${randomElement}:${nextCharacterIdentifier(text)}}`;
    }

    return `{${randomElement}}`;
}

function nextCharacterIdentifier(text: string): number {
    const characterIdentifierRegex = new RegExp(String.raw`\{${RandomElementEnum.CHARACTER}:(\d+)\}`, 'gi');
    const identifiers = Array.from(text.matchAll(characterIdentifierRegex), match => Number(match[1]));

    return Math.max(0, ...identifiers) + 1;
}

export function applySelectedTextFormatting(
    currentFullText: string,
    selection: TextSelection,
    type: FormattingType
): FormatOperationResult {
    const selectedText = currentFullText.substring(selection.start, selection.end);
    const cleanText = cleanExistingFormatting(selectedText);
    const formattedText = applyFormattingForType(cleanText, type);

    const newFullText =
        currentFullText.substring(0, selection.start) +
        formattedText +
        currentFullText.substring(selection.end);

    return {
        newFullText,
        modifiedPart: formattedText
    };
}

export function clearSelectedTextFormattingLogic(
    currentFullText: string,
    selection: TextSelection
): FormatOperationResult {
    const selectedText = currentFullText.substring(selection.start, selection.end);
    const cleanText = cleanExistingFormatting(selectedText);

    const newFullText =
        currentFullText.substring(0, selection.start) +
        cleanText +
        currentFullText.substring(selection.end);

    return {
        newFullText,
        modifiedPart: cleanText
    };
}

export function insertTextAtPositionLogic(
    currentFullText: string,
    position: number,
    textToInsert: string
): string {
    return (
        currentFullText.substring(0, position) +
        textToInsert +
        currentFullText.substring(position)
    );
}
