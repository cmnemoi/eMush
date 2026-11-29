<?php

declare(strict_types=1);

namespace Mush\Communications\Service;

use Mush\Communications\Entity\NeronVersion;
use Mush\Communications\Event\NeronVersionUpdatedEvent;
use Mush\Communications\Repository\NeronVersionRepositoryInterface;
use Mush\Game\Service\EventServiceInterface;

final readonly class UpdateNeronVersionService
{
    public function __construct(
        private EventServiceInterface $eventService,
        private NeronVersionRepositoryInterface $neronVersionRepository,
    ) {}

    public function execute(int $daedalusId, float $efficiency = 1, ?int $fixedIncrement = null): bool
    {
        $neronVersion = $this->neronVersionRepository->findByDaedalusIdOrThrow($daedalusId);
        $this->incrementNeronVersion($neronVersion, $efficiency, $fixedIncrement);

        $this->eventService->callEvent(
            event: new NeronVersionUpdatedEvent($daedalusId, $neronVersion->majorHasBeenUpdated()),
            name: NeronVersionUpdatedEvent::class,
        );

        return $neronVersion->majorHasBeenUpdated();
    }

    private function incrementNeronVersion(NeronVersion $neronVersion, float $efficiency, ?int $fixedIncrement): void
    {
        $minorVersionIncrement = $fixedIncrement ?? $this->generateFrom($neronVersion->getMajor(), $efficiency);
        $neronVersion->increment($minorVersionIncrement);

        $this->neronVersionRepository->save($neronVersion);
    }

    private function generateFrom(int $neronMajorVersion, float $efficiency): int
    {
        return (int) ceil((100 / $neronMajorVersion) * $efficiency);
    }
}
