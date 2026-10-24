<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Mush\Player\Enum\ComparisonOperatorEnum;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class NumberFilter
{
    public const int MAX_VALUE = 999_999;

    public function __construct(
        public ComparisonOperatorEnum $operator,
        #[Assert\Range(min: 0, max: self::MAX_VALUE)]
        public int $value,
    ) {}
}
