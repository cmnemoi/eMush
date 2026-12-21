<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

use Mush\Skill\Enum\SkillEnum;

/**
 * Raises a violation if the player (or the action target) does not have the required skill.
 */
final class HasSkill extends ClassConstraint
{
    public const string PLAYER = 'player';
    public const string PARAMETER = 'parameter';

    public string $message = 'You do not have the required skill to perform this action.';

    public SkillEnum $skill;

    /**
     * Other skills granting the same action: having any of them is enough.
     *
     * @var SkillEnum[]
     */
    public array $alternativeSkills = [];

    /** Who must have the skill: the player performing the action, or the action target. */
    public string $target = self::PLAYER;

    /** When set, the skill is only required when the action is performed with this action config. */
    public ?string $actionConfig = null;
}
