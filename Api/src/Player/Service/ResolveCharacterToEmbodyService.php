<?php

declare(strict_types=1);

namespace Mush\Player\Service;

use Mush\Daedalus\Entity\Daedalus;
use Mush\Game\Enum\CharacterEnum;
use Mush\Game\Service\Random\GetRandomElementsFromArrayServiceInterface;
use Mush\Player\Entity\Config\CharacterConfig;
use Mush\Player\Exception\CharacterNotAvailableException;

/**
 * Resolves the character a new player will embody aboard a Daedalus.
 *
 * Must be called while holding a lock on the Daedalus: availability is read from its players,
 * so another player could otherwise embody the same character concurrently.
 */
final readonly class ResolveCharacterToEmbodyService
{
    public function __construct(private GetRandomElementsFromArrayServiceInterface $getRandomElementsFromArray) {}

    /**
     * @return CharacterEnum::*
     *
     * @throws CharacterNotAvailableException
     */
    public function execute(Daedalus $daedalus, string $requestedCharacter): string
    {
        if ($this->isRandom($requestedCharacter)) {
            return $this->randomCharacterStillAvailable($daedalus);
        }

        return $this->characterAvailableAboard($daedalus, $requestedCharacter)->getCharacterName();
    }

    private function isRandom(string $requestedCharacter): bool
    {
        return $requestedCharacter === CharacterEnum::RANDOM;
    }

    /**
     * @return CharacterEnum::*
     */
    private function randomCharacterStillAvailable(Daedalus $daedalus): string
    {
        $charactersStillAvailable = $daedalus->getCharactersStillAvailable()->toArray();
        if (\count($charactersStillAvailable) === 0) {
            throw new CharacterNotAvailableException(CharacterEnum::RANDOM);
        }

        /** @var CharacterConfig $character */
        $character = $this->getRandomElementsFromArray->execute($charactersStillAvailable, 1)->first();

        return $character->getCharacterName();
    }

    /**
     * Rejects characters already embodied, as well as characters not part of this Daedalus' crew (e.g. Chao when Andie and Derek are aboard).
     */
    private function characterAvailableAboard(Daedalus $daedalus, string $character): CharacterConfig
    {
        return $daedalus->getCharactersStillAvailable()->getCharacter($character)
            ?? throw new CharacterNotAvailableException($character);
    }
}
