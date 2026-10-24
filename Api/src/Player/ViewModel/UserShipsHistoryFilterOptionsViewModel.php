<?php

declare(strict_types=1);

namespace Mush\Player\ViewModel;

final readonly class UserShipsHistoryFilterOptionsViewModel
{
    public function __construct(
        /** @var string[] $shipEndCauses */
        public array $shipEndCauses,
        /** @var string[] $playerEndCauses */
        public array $playerEndCauses,
        /** @var string[] $highlights */
        public array $highlights,
    ) {}
}
