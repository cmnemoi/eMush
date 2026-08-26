<?php

declare(strict_types=1);

namespace Mush\Achievement\ValueObject;

use Mush\Achievement\Enum\StatisticEnum;

final class StatisticGain
{
    public function __construct(
        private readonly StatisticEnum $statisticKey,
        private int $count,
        private readonly int $existing = 0,
    ) {}

    public static function fromArray(array $array): self
    {
        return new self(
            statisticKey: StatisticEnum::from($array['statisticKey']),
            count: $array['count'],
            existing: $array['existing'] ?? 0,
        );
    }

    public function getStatisticKey(): StatisticEnum
    {
        return $this->statisticKey;
    }

    public function getCount(): int
    {
        return $this->count;
    }

    public function getExisting(): int
    {
        return $this->existing;
    }

    public function incrementCount(int $amount): void
    {
        $this->count += $amount;
    }

    public function toArray(): array
    {
        return [
            'statisticKey' => $this->statisticKey->value,
            'count' => $this->count,
            'existing' => $this->existing,
        ];
    }
}
