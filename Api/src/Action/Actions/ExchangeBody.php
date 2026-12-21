<?php

declare(strict_types=1);

namespace Mush\Action\Actions;

use Mush\Action\Entity\ActionResult\ActionResult;
use Mush\Action\Entity\ActionResult\Success;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Enum\ActionImpossibleCauseEnum;
use Mush\Action\Service\ActionServiceInterface;
use Mush\Action\Validator\ClassConstraint;
use Mush\Action\Validator\GameVariableLevel;
use Mush\Action\Validator\HasSkill;
use Mush\Action\Validator\HasStatus;
use Mush\Action\Validator\Reach;
use Mush\Equipment\Enum\ReachEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\Entity\Player;
use Mush\Player\Enum\PlayerNotificationEnum;
use Mush\Player\Enum\PlayerVariableEnum;
use Mush\Player\Event\PlayerEvent;
use Mush\Player\Repository\PlayerRepositoryInterface;
use Mush\Player\Service\UpdatePlayerNotificationService;
use Mush\RoomLog\Entity\LogParameterInterface;
use Mush\Skill\Entity\Skill;
use Mush\Skill\Enum\SkillEnum;
use Mush\Skill\Service\AddSkillToPlayerService;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\Status\Service\StatusServiceInterface;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ExchangeBody extends AbstractAction
{
    protected ActionEnum $name = ActionEnum::EXCHANGE_BODY;

    public function __construct(
        EventServiceInterface $eventService,
        ActionServiceInterface $actionService,
        ValidatorInterface $validator,
        private AddSkillToPlayerService $addSkillToPlayer,
        private UpdatePlayerNotificationService $updatePlayerNotification,
        private PlayerRepositoryInterface $playerRepository,
        private StatusServiceInterface $statusService,
        private TranslationServiceInterface $translationService
    ) {
        parent::__construct($eventService, $actionService, $validator);
    }

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addConstraint(new HasSkill([
            'skill' => SkillEnum::TRANSFER,
            'groups' => [ClassConstraint::VISIBILITY],
        ]));
        $metadata->addConstraints([
            new Reach([
                'reach' => ReachEnum::ROOM,
                'groups' => [ClassConstraint::VISIBILITY],
            ]),
            new HasStatus([
                'status' => PlayerStatusEnum::MUSH,
                'target' => HasStatus::PARAMETER,
                'contain' => false,
                'groups' => ['visibility'],
            ]),
            new HasStatus([
                'status' => PlayerStatusEnum::HAS_EXCHANGED_BODY,
                'target' => HasStatus::PLAYER,
                'contain' => false,
                'groups' => ['execute'],
                'message' => ActionImpossibleCauseEnum::UNIQUE_ACTION,
            ]),
            new GameVariableLevel([
                'variableName' => PlayerVariableEnum::SPORE,
                'target' => GameVariableLevel::TARGET_PLAYER,
                'checkMode' => GameVariableLevel::IS_MIN,
                'groups' => ['execute'],
                'message' => ActionImpossibleCauseEnum::TRANSFER_NO_SPORE,
            ]),
        ]);
    }

    public function support(?LogParameterInterface $target, array $parameters): bool
    {
        return $target instanceof Player;
    }

    protected function checkResult(): ActionResult
    {
        return new Success();
    }

    protected function applyEffect(ActionResult $result): void
    {
        $this->exchangePlayerUsers();

        $this->makeTargetMush();
        $this->transferMushStatuses();
        $this->transferMushSkills();
        $this->makePlayerHuman();

        $this->createHasExchangedBodyStatus();
        $this->createTargetNotification();
        $this->createPlayerNotification();

        // Add some details to allow player swap in front-end
        $result->addDetail('playerId', $this->target()->getId());
    }

    private function exchangePlayerUsers(): void
    {
        $player = $this->player;
        $target = $this->target();

        $playerUser = $player->getUser();
        $targetUser = $target->getUser();

        $playerInfo = $player->getPlayerInfo();
        $targetInfo = $target->getPlayerInfo();

        $playerInfo->updateUser($targetUser);
        $targetInfo->updateUser($playerUser);

        $this->playerRepository->save($player);
        $this->playerRepository->save($target);
    }

    private function transferMushStatuses(): void
    {
        $statusesFromPlayer = $this->player->getStatusesByName(PlayerStatusEnum::MUSH_SKILL_STATUSES_SWAPPED_BY_TRANSFER);
        $statusesFromTarget = $this->target()->getStatusesByName(PlayerStatusEnum::MUSH_SKILL_STATUSES_SWAPPED_BY_TRANSFER);

        foreach ($statusesFromPlayer as $status) {
            $this->statusService->removeStatus($status->getName(), $this->player, $this->getTags(), new \DateTime());
        }
        foreach ($statusesFromTarget as $status) {
            $this->statusService->removeStatus($status->getName(), $this->target(), $this->getTags(), new \DateTime());
        }
        foreach ($statusesFromPlayer as $status) {
            $this->statusService->createStatusFromName($status->getName(), $this->target(), $this->getTags(), new \DateTime());
        }
        foreach ($statusesFromTarget as $status) {
            $this->statusService->createStatusFromName($status->getName(), $this->player, $this->getTags(), new \DateTime());
        }
    }

    private function transferMushSkills(): void
    {
        $this->player
            ->getMushSkills()
            ->map(fn (Skill $skill) => $this->addSkillToPlayer->execute($skill->getName(), $this->target()));
    }

    private function makeTargetMush(): void
    {
        /** @var Player $target */
        $target = $this->target;

        $event = new PlayerEvent(
            $target,
            $this->getTags(),
            new \DateTime(),
        );
        $event->setAuthor($this->player);
        $this->eventService->callEvent($event, PlayerEvent::CONVERSION_PLAYER);
    }

    private function makePlayerHuman(): void
    {
        $this->statusService->removeStatus(
            statusName: PlayerStatusEnum::MUSH,
            holder: $this->player,
            tags: $this->getTags(),
            time: new \DateTime(),
        );
    }

    private function createHasExchangedBodyStatus(): void
    {
        $this->statusService->createStatusFromName(
            statusName: PlayerStatusEnum::HAS_EXCHANGED_BODY,
            holder: $this->target(),
            tags: $this->getTags(),
            time: new \DateTime(),
        );
    }

    private function createTargetNotification(): void
    {
        $this->updatePlayerNotification->execute($this->target(), PlayerNotificationEnum::EXCHANGE_BODY_MUSH);
    }

    private function createPlayerNotification(): void
    {
        $this->updatePlayerNotification->execute($this->player, PlayerNotificationEnum::EXCHANGE_BODY_HUMAN);
    }

    private function target(): Player
    {
        if ($this->target instanceof Player) {
            return $this->target;
        }

        throw new \RuntimeException('Target is not a player');
    }
}
