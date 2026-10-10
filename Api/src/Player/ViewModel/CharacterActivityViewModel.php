<?php

declare(strict_types=1);

namespace Mush\Player\ViewModel;

final readonly class CharacterActivityViewModel
{
    /**
     * @param array<string, int> $skills every skill the character can pick => number of times picked, most picked first
     */
    public function __construct(
        public string $character,
        public int $cycles,
        public int $ships,
        public array $skills,
    ) {}
}
