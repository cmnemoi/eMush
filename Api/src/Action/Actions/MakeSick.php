<?php

declare(strict_types=1);

namespace Mush\Action\Actions;

use Mush\Action\Entity\ActionResult\ActionResult;
use Mush\Action\Entity\ActionResult\Success;
use Mush\Action\Enum\ActionEnum;
use Mush\Action\Enum\ActionImpossibleCauseEnum;
use Mush\Action\Service\ActionServiceInterface;
use Mush\Action\Validator\CanHaveDiseaseForCause;
use Mush\Action\Validator\ClassConstraint;
use Mush\Action\Validator\HasSkill;
use Mush\Action\Validator\HasStatus;
use Mush\Action\Validator\PlaceType;
use Mush\Action\Validator\Reach;
use Mush\Disease\Enum\DiseaseCauseEnum;
use Mush\Disease\Service\DiseaseCauseServiceInterface;
use Mush\Equipment\Enum\ReachEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\EventServiceInterface;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\Entity\Player;
use Mush\RoomLog\Entity\LogParameterInterface;
use Mush\RoomLog\Service\RoomLogServiceInterface;
use Mush\Skill\Enum\SkillEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Class implementing the "Make sick" action.
 * This action is granted by the skill bacterial contact.
 *
 * For 1 PA, "Make sick" gives the targeted player a disease in a delay from 1 to 5 cycles
 *
 * More info : http://mushpedia.com/wiki/Bacteriophiliac
 */
class MakeSick extends AbstractAction
{
    public const MAKE_SICK_DELAY_MIN = 1;
    public const MAKE_SICK_DELAY_LENGTH = 4;

    protected ActionEnum $name = ActionEnum::MAKE_SICK;
    protected DiseaseCauseServiceInterface $diseaseCauseService;

    public function __construct(
        EventServiceInterface $eventService,
        ActionServiceInterface $actionService,
        ValidatorInterface $validator,
        DiseaseCauseServiceInterface $diseaseCauseService,
        private RoomLogServiceInterface $roomLogService,
        private TranslationServiceInterface $translationService,
    ) {
        parent::__construct($eventService, $actionService, $validator);

        $this->diseaseCauseService = $diseaseCauseService;
    }

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addConstraint(new HasSkill([
            'skill' => SkillEnum::BACTEROPHILIAC,
            'groups' => [ClassConstraint::VISIBILITY],
        ]));
        $metadata->addConstraint(new Reach(['reach' => ReachEnum::ROOM, 'groups' => ['visibility']]));
        $metadata->addConstraint(new HasStatus([
            'status' => PlayerStatusEnum::MUSH,
            'contain' => false,
            'groups' => ['visibility'],
        ]));
        $metadata->addConstraint(new PlaceType(['groups' => ['execute'], 'type' => 'planet', 'allowIfTypeMatches' => false, 'message' => ActionImpossibleCauseEnum::ON_PLANET]));
        $metadata->addConstraint(new CanHaveDiseaseForCause(['groups' => ['execute'], 'cause' => DiseaseCauseEnum::MAKE_SICK, 'message' => ActionImpossibleCauseEnum::MAKE_SICK_TARGET_ALREADY_SICK]));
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
        /** @var Player $target */
        $target = $this->target;

        $disease = $this->diseaseCauseService->handleDiseaseForCause(
            $this->getActionName(),
            $target,
            self::MAKE_SICK_DELAY_MIN,
            self::MAKE_SICK_DELAY_LENGTH
        );

        if ($disease->isNull()) {
            return;
        }

        $translatedName = $this->translationService->translate($disease->getName(), [], 'disease', $this->player->getLanguage());

        $this->roomLogService->createLog(
            'make_sick.author_log',
            $this->player->getPlace(),
            VisibilityEnum::PRIVATE,
            'actions_log',
            $this->player,
            ['disease' => $translatedName, 'delay' => $disease->getDuration()]
        );
    }
}
