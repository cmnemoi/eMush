<?php

declare(strict_types=1);

namespace Mush\Player\Query;

final readonly class UserCharacterActivityQuery
{
    public function __construct(
        public string $userId,
        public string $language,
    ) {}
}
