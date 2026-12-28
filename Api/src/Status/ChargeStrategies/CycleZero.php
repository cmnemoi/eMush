<?php

declare(strict_types=1);

namespace Mush\Status\ChargeStrategies;

use Mush\Game\Event\VariableEventInterface;
use Mush\Status\Entity\ChargeStatus;
use Mush\Status\Enum\ChargeStrategyTypeEnum;

class CycleZero extends AbstractChargeStrategy
{
    protected string $name = ChargeStrategyTypeEnum::CYCLE_ZERO;

    public function apply(ChargeStatus $status, array $reasons, \DateTime $time): ?ChargeStatus
    {
        if ($status->getCharge() === 0) {
            return $status;
        }

        $this->statusService->updateCharge(
            $status,
            0,
            $reasons,
            $time,
            VariableEventInterface::SET_VALUE
        );

        return $status;
    }
}
