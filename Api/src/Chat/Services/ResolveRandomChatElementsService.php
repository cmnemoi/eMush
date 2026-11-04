<?php

declare(strict_types=1);

namespace Mush\Chat\Services;

use Mush\Chat\Enum\RandomChatElementEnum;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Game\Service\Random\GetRandomElementsFromArrayServiceInterface;
use Mush\Game\Service\Random\GetRandomIntegerServiceInterface;
use Mush\Player\Entity\Player;

/**
 * Rolls every random element (e.g. `{d6}`) of a message, turning it into a resolved element (e.g. `{d6:4}`).
 *
 * Values already present in the message (e.g. `{d6:6}`) are discarded and rolled again, so players cannot forge results.
 *
 * Characters are picked among the alive crew of the Daedalus. `{char}` picks any crewmate, while `{char:X}` picks the
 * same crewmate for every occurrence of the identifier `X`, and a different one for each identifier while possible.
 */
final readonly class ResolveRandomChatElementsService
{
    public function __construct(
        private GetRandomIntegerServiceInterface $getRandomInteger,
        private GetRandomElementsFromArrayServiceInterface $getRandomElementsFromArray,
    ) {}

    public function execute(string $message, Daedalus $daedalus): string
    {
        $crew = $this->aliveCrew($daedalus);
        $crewByIdentifier = $this->assignCrewToIdentifiers($this->characterIdentifiers($message), $crew);

        return preg_replace_callback(
            $this->randomElementPattern(),
            fn (array $matches) => $this->resolveMatch($matches, $crew, $crewByIdentifier),
            $message
        ) ?? $message;
    }

    /**
     * @param string[]              $matches
     * @param string[]              $crew
     * @param array<string, string> $crewByIdentifier
     */
    private function resolveMatch(array $matches, array $crew, array $crewByIdentifier): string
    {
        return $this->resolve(
            RandomChatElementEnum::from(mb_strtolower($matches[1])),
            $matches[2] ?? '',
            $crew,
            $crewByIdentifier,
        );
    }

    /**
     * @return non-empty-string
     */
    private function randomElementPattern(): string
    {
        return '/\{(' . RandomChatElementEnum::valuesPattern() . ')(?::([^{}]*))?\}/i';
    }

    /**
     * @return string[]
     */
    private function aliveCrew(Daedalus $daedalus): array
    {
        return array_values(array_map(
            static fn (Player $player) => $player->getName(),
            $daedalus->getPlayers()->getPlayerAlive()->toArray(),
        ));
    }

    /**
     * @return string[]
     */
    private function characterIdentifiers(string $message): array
    {
        preg_match_all('/\{' . RandomChatElementEnum::CHARACTER->value . ':([^{}]+)\}/i', $message, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * @param string[] $identifiers
     * @param string[] $crew
     *
     * @return array<string, string>
     */
    private function assignCrewToIdentifiers(array $identifiers, array $crew): array
    {
        if ($crew === []) {
            return [];
        }

        $shuffledCrew = $this->getRandomElementsFromArray->execute($crew, \count($crew))->getValues();

        $crewByIdentifier = [];
        foreach ($identifiers as $index => $identifier) {
            $crewByIdentifier[$identifier] = $shuffledCrew[$index % \count($shuffledCrew)];
        }

        return $crewByIdentifier;
    }

    /**
     * @param string[]              $crew
     * @param array<string, string> $crewByIdentifier
     */
    private function resolve(RandomChatElementEnum $element, string $identifier, array $crew, array $crewByIdentifier): string
    {
        if ($element === RandomChatElementEnum::CHARACTER) {
            return $this->resolveCharacter($identifier, $crew, $crewByIdentifier);
        }

        return $this->format($element, $this->pickRandom($element->possibleValues()));
    }

    /**
     * @param string[]              $crew
     * @param array<string, string> $crewByIdentifier
     */
    private function resolveCharacter(string $identifier, array $crew, array $crewByIdentifier): string
    {
        if ($crew === []) {
            return \sprintf('{%s}', RandomChatElementEnum::CHARACTER->value);
        }

        return $this->format(RandomChatElementEnum::CHARACTER, $crewByIdentifier[$identifier] ?? $this->pickRandom($crew));
    }

    private function format(RandomChatElementEnum $element, string $value): string
    {
        return \sprintf('{%s:%s}', $element->value, $value);
    }

    /**
     * @param string[] $values
     */
    private function pickRandom(array $values): string
    {
        return $values[$this->getRandomInteger->execute(0, \count($values) - 1)];
    }
}
