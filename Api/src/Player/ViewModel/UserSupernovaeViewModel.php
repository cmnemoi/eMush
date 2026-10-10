<?php

declare(strict_types=1);

namespace Mush\Player\ViewModel;

final readonly class UserSupernovaeViewModel
{
    public function __construct(
        public int $gold,
        public int $silver,
        public int $bronze,
        public int $discovered,
        public int $special,
        public int $normal,
    ) {}
}
