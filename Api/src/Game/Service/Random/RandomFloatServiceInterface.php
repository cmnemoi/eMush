<?php

declare(strict_types=1);

namespace Mush\Game\Service\Random;

interface RandomFloatServiceInterface
{
    /**
     * @return float between min (exclusive) and max (inclusive)
     */
    public function generateBetween(float $min, float $max): float;
}
