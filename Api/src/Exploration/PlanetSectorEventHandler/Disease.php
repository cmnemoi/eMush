<?php

declare(strict_types=1);

namespace Mush\Exploration\PlanetSectorEventHandler;

use Doctrine\ORM\EntityManagerInterface;
use Mush\Disease\Enum\DiseaseCauseEnum;
use Mush\Disease\Service\DiseaseCauseServiceInterface;
use Mush\Exploration\Entity\ExplorationLog;
use Mush\Exploration\Event\PlanetSectorEvent;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\RoomLog\Enum\LogEnum;
use Mush\RoomLog\Service\RoomLogServiceInterface;

final class Disease extends AbstractPlanetSectorEventHandler
{
    private DiseaseCauseServiceInterface $diseaseCauseService;
    private RoomLogServiceInterface $roomLogService;

    public function __construct(
        EntityManagerInterface $entityManager,
        EventServiceInterface $eventService,
        RandomServiceInterface $randomService,
        TranslationServiceInterface $translationService,
        DiseaseCauseServiceInterface $diseaseCauseService,
        RoomLogServiceInterface $roomLogService
    ) {
        parent::__construct($entityManager, $eventService, $randomService, $translationService);
        $this->diseaseCauseService = $diseaseCauseService;
        $this->roomLogService = $roomLogService;
    }

    public function getName(): string
    {
        return PlanetSectorEvent::DISEASE;
    }

    public function handle(PlanetSectorEvent $event): ExplorationLog
    {
        $diseasedPlayer = $this->randomService->getRandomPlayer($event->getExploration()->getNotLostActiveExplorators());

        $disease = $this->diseaseCauseService->handleDiseaseForCause(
            cause: DiseaseCauseEnum::EXPLORATION,
            player: $diseasedPlayer,
            time: $event->getTime(),
        );

        if ($disease->isNull()) {
            $disease->getDiseaseConfig()->setDiseaseName('fake_name');
        }

        if ($disease->isNull() === false || $diseasedPlayer->isMush()) {
            $this->roomLogService->createLog(
                logKey: LogEnum::DISEASE_BY_ALIEN_TRAVEL,
                place: $diseasedPlayer->getPlace(),
                visibility: VisibilityEnum::PRIVATE,
                type: 'event_log',
                player: $diseasedPlayer,
                parameters: [
                    'disease' => $disease->getName(),
                    'is_player_mush' => $diseasedPlayer->isMush() ? 'true' : 'false',
                ],
                dateTime: $event->getTime(),
            );
        }

        $logParameters = $this->getLogParameters($event);
        $logParameters[$diseasedPlayer->getLogKey()] = $diseasedPlayer->getLogName();

        return $this->createExplorationLog($event, $logParameters);
    }
}
