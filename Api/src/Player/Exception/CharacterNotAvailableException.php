<?php

declare(strict_types=1);

namespace Mush\Player\Exception;

final class CharacterNotAvailableException extends \RuntimeException
{
    public function __construct(string $character)
    {
        parent::__construct("Character {$character} is not available anymore.");
    }
}
