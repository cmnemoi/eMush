<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Player\Entity;

use Mush\Player\Entity\ClosedPlayer;
use Mush\Skill\Enum\SkillEnum;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ClosedPlayerSkillsTest extends TestCase
{
    public function testShouldHaveNoSkillByDefault(): void
    {
        $closedPlayer = $this->givenClosedPlayer();

        self::assertSame([], $closedPlayer->getHumanSkills());
        self::assertSame([], $closedPlayer->getMushSkills());
    }

    public function testShouldRecordHumanSkillsInOrder(): void
    {
        $closedPlayer = $this->givenClosedPlayer();

        $closedPlayer->recordSkill(SkillEnum::TECHNICIAN);
        $closedPlayer->recordSkill(SkillEnum::PILOT);

        self::assertSame(['technician', 'pilot'], $closedPlayer->getHumanSkills());
        self::assertSame([], $closedPlayer->getMushSkills());
    }

    public function testShouldRecordMushSkillsSeparately(): void
    {
        $closedPlayer = $this->givenClosedPlayer();

        $closedPlayer->recordSkill(SkillEnum::TECHNICIAN);
        $closedPlayer->recordSkill(SkillEnum::SABOTEUR);

        self::assertSame(['technician'], $closedPlayer->getHumanSkills());
        self::assertSame(['saboteur'], $closedPlayer->getMushSkills());
    }

    public function testShouldNotRecordTheSameSkillTwice(): void
    {
        $closedPlayer = $this->givenClosedPlayer();

        $closedPlayer->recordSkill(SkillEnum::TECHNICIAN);
        $closedPlayer->recordSkill(SkillEnum::TECHNICIAN);
        $closedPlayer->recordSkill(SkillEnum::SABOTEUR);
        $closedPlayer->recordSkill(SkillEnum::SABOTEUR);

        self::assertSame(['technician'], $closedPlayer->getHumanSkills());
        self::assertSame(['saboteur'], $closedPlayer->getMushSkills());
    }

    private function givenClosedPlayer(): ClosedPlayer
    {
        return new ClosedPlayer();
    }
}
