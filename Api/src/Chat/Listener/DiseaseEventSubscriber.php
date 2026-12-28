<?php

declare(strict_types=1);

namespace Mush\Chat\Listener;

use Mush\Chat\Enum\TipEnum;
use Mush\Chat\Enum\TipTypeEnum;
use Mush\Chat\Services\TipService;
use Mush\Disease\Enum\MedicalConditionTypeEnum;
use Mush\Disease\Event\DiseaseEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final readonly class DiseaseEventSubscriber implements EventSubscriberInterface
{
    public function __construct(private TipService $tipService) {}

    public static function getSubscribedEvents(): array
    {
        return [
            DiseaseEvent::APPEAR_DISEASE => 'onAppearDisease',
        ];
    }

    public function onAppearDisease(DiseaseEvent $event): void
    {
        $tipName = match ($event->getDiseaseConfig()->getType()) {
            MedicalConditionTypeEnum::DISEASE => TipEnum::DISEASE_RECEIVED,
            MedicalConditionTypeEnum::DISORDER => TipEnum::DISORDER_RECEIVED,
            MedicalConditionTypeEnum::INJURY => TipEnum::INJURY_RECEIVED,
            default => null
        };

        if ($tipName) {
            $this->tipService->createTipForPlayer($tipName, TipTypeEnum::GENERAL, $event->getPlayerDisease()->getPlayer());
        }
    }
}
