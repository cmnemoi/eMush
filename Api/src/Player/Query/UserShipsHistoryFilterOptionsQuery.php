<?php

declare(strict_types=1);

namespace Mush\Player\Query;

final readonly class UserShipsHistoryFilterOptionsQuery
{
    public function __construct(
        public string $userId,
    ) {}
}
