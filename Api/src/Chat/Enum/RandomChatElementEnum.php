<?php

declare(strict_types=1);

namespace Mush\Chat\Enum;

enum RandomChatElementEnum: string
{
    case D2 = 'd2';
    case D4 = 'd4';
    case D6 = 'd6';
    case D8 = 'd8';
    case D10 = 'd10';
    case D12 = 'd12';
    case D20 = 'd20';
    case D100 = 'd100';
    case LETTER = 'letter';
    case CONSONANT = 'consonant';
    case VOWEL = 'vowel';
    case RPS = 'rps';
    case CARD = 'card';
    case CHARACTER = 'char';

    private const array VOWELS = ['A', 'E', 'I', 'O', 'U', 'Y'];
    private const array RPS_VALUES = ['rock', 'paper', 'scissors'];
    private const array D2_VALUES = ['heads', 'tails'];
    private const array CARD_RANKS = ['ace', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'jack', 'queen', 'king'];
    private const array CARD_SUITS = ['spades', 'hearts', 'diamonds', 'clubs'];

    /**
     * Possible values of every element but characters, as they depend on the Daedalus crew.
     *
     * @return string[]
     */
    public function possibleValues(): array
    {
        return match ($this) {
            self::D2 => self::D2_VALUES,
            self::D4 => self::diceValues(4),
            self::D6 => self::diceValues(6),
            self::D8 => self::diceValues(8),
            self::D10 => self::diceValues(10),
            self::D12 => self::diceValues(12),
            self::D20 => self::diceValues(20),
            self::D100 => self::diceValues(100),
            self::LETTER => self::letters(),
            self::CONSONANT => self::consonants(),
            self::VOWEL => self::VOWELS,
            self::RPS => self::RPS_VALUES,
            self::CARD => self::cards(),
            self::CHARACTER => throw new \LogicException('Possible characters depend on the Daedalus crew'),
        };
    }

    public static function valuesPattern(): string
    {
        return implode('|', array_map(static fn (self $element) => $element->value, self::cases()));
    }

    /**
     * @return string[]
     */
    private static function diceValues(int $faces): array
    {
        return array_map('strval', range(1, $faces));
    }

    /**
     * @return string[]
     */
    private static function letters(): array
    {
        return range('A', 'Z');
    }

    /**
     * @return string[]
     */
    private static function consonants(): array
    {
        return array_values(array_diff(self::letters(), self::VOWELS));
    }

    /**
     * @return string[]
     */
    private static function cards(): array
    {
        $cards = [];
        foreach (self::CARD_SUITS as $suit) {
            foreach (self::CARD_RANKS as $rank) {
                $cards[] = "{$rank}_{$suit}";
            }
        }

        return $cards;
    }
}
