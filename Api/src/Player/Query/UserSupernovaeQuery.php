<?php

declare(strict_types=1);

namespace Mush\Player\Query;

final readonly class UserSupernovaeQuery
{
    public function __construct(
        public string $userId,
    ) {}
}
