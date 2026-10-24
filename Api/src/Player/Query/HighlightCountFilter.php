<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Mush\Player\Enum\ComparisonOperatorEnum;
use Mush\Player\Enum\ShipHighlightEnum;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class HighlightCountFilter
{
    public function __construct(
        #[Assert\Choice(callback: [ShipHighlightEnum::class, 'getCounted'])]
        public ShipHighlightEnum $highlight,
        public ComparisonOperatorEnum $operator,
        #[Assert\Range(min: 0, max: NumberFilter::MAX_VALUE)]
        public int $value,
    ) {}

    public function toNumberFilter(): NumberFilter
    {
        return new NumberFilter($this->operator, $this->value);
    }
}
