<?php

declare(strict_types=1);

namespace Mush\Project\Service;

use Mush\Equipment\Enum\GearItemEnum;
use Mush\Game\Event\AbstractVariableEvent;
use Mush\Game\Service\EventServiceInterface;
use Mush\Place\Enum\RoomEnum;
use Mush\Player\Entity\Player;
use Mush\Project\Entity\Project;
use Mush\Project\ValueObject\PlayerEfficiency;
use Mush\Status\Enum\PlayerStatusEnum;

final readonly class GetPlayerEfficiencyForProjectService
{
    public function __construct(
        private EventServiceInterface $eventService,
    ) {}

    public function execute(Project $project, Player $player): PlayerEfficiency
    {
        $min = $this->getMinEfficiencyForProject($project, $player);
        $max = (int) min($min * 1.5, 100);

        return new PlayerEfficiency(
            $player->getDaedalus()->getNeronFriends() > 0 && $project->isNeronProject() ? $max : $min,
            $max
        );
    }

    public function efficiencyIsZeroForProject(Project $project, Player $player): bool
    {
        return $this->execute($project, $player)->max === 0;
    }

    private function getMinEfficiencyForProject(Project $project, Player $player): int
    {
        if ($player->hasStatus(PlayerStatusEnum::GENIUS_IDEA) && $project->isNotPilgred()) {
            return 100;
        }

        $efficiency = $project->getEfficiency()
                        + $project->getBonusFromSkillsForPlayers($player)
                        - $project->getMalusFromPlayerParticipation($player)
                        + $this->getCpuPriorityBonus($project, $player)
                        + $this->getPrintedCircuitJellyBonus($project, $player);

        $efficiency = $this->getModifierChanges($project, $player, $efficiency);

        return min(100, max(0, $efficiency));
    }

    private function getModifierChanges(Project $project, Player $player, int $efficiency): int
    {
        $event = new AbstractVariableEvent(
            AbstractVariableEvent::PROJECT_EFFICIENCY,
            $efficiency,
            [$project->getLogName(), $project->getType()],
            new \DateTime()
        );
        $event->setAuthor($player);

        /** @var AbstractVariableEvent $result */
        $result = $this->eventService->computeEventModifications($event, AbstractVariableEvent::CHANGE_VARIABLE);

        return $result->getRoundedQuantity();
    }

    private function getCpuPriorityBonus(Project $project, Player $player): int
    {
        $neron = $player->getDaedalus()->getNeron();

        if ($project->isAffectedByPriority($neron->getCpuPriority())) {
            $neronFriends = $player->getDaedalus()->getNeronFriends();

            return ($neronFriends + 1) * Project::CPU_PRIORITY_BONUS;
        }

        return 0;
    }

    private function getPrintedCircuitJellyBonus(Project $project, Player $player): int
    {
        $nexus = $player->getDaedalus()->getPlaceByNameOrThrow(RoomEnum::NEXUS);
        if ($project->isResearchProject() && $nexus->hasEquipmentByName(GearItemEnum::PRINTED_CIRCUIT_JELLY)) {
            return Project::PRINTED_CIRCUIT_JELLY;
        }

        return 0;
    }
}
