<?php

declare(strict_types=1);

namespace Mush\tests\functional\Skill\Service;

use Mush\Equipment\Enum\ItemEnum;
use Mush\Player\Entity\Player;
use Mush\Skill\Enum\SkillEnum;
use Mush\Skill\Service\AddSkillToPlayerService;
use Mush\Status\Enum\SkillPointsEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class AddSkillToPlayerServiceCest extends AbstractFunctionalTest
{
    private AddSkillToPlayerService $addSkillToPlayerService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->addSkillToPlayerService = $I->grabService(AddSkillToPlayerService::class);
    }

    public function shouldAddSkillToPlayer(FunctionalTester $I): void
    {
        $this->whenIAddSkillToPlayer(SkillEnum::TECHNICIAN);

        $this->thenPlayerShouldHaveSkill(SkillEnum::TECHNICIAN, $I);
    }

    public function shouldRecordSkillOnClosedPlayer(FunctionalTester $I): void
    {
        $this->whenIAddSkillToPlayer(SkillEnum::TECHNICIAN);

        $this->thenClosedPlayerShouldHaveHumanSkills([SkillEnum::TECHNICIAN->value], $I);
    }

    public function shouldCreateSkillModifierForDaedalus(FunctionalTester $I): void
    {
        $this->whenIAddSkillToPlayer(SkillEnum::MANKIND_ONLY_HOPE);

        $this->thenDaedalusShouldHaveOnlyHopeModifier($I);
    }

    public function shouldCreateSkillModifierForPlayer(FunctionalTester $I): void
    {
        $this->whenIAddSkillToPlayer(SkillEnum::TECHNICIAN);

        $this->thenPlayerShouldHaveTechnicianModifier($I);
    }

    public function shouldCreateStartingItemsForPlayer(FunctionalTester $I): void
    {
        $this->whenIAddSkillToPlayer(SkillEnum::GREEN_THUMB);

        $this->thenPlayerShouldHaveItemsInInventory(ItemEnum::HYDROPOT, $I);
    }

    public function shouldCreateStatusesForPlayer(FunctionalTester $I): void
    {
        $this->whenIAddSkillToPlayer(SkillEnum::TECHNICIAN);

        $this->thenPlayerShouldHaveTechnicianSpecialistPoints($I);
    }

    public function shouldCreateMultipleStatusesForPlayer(FunctionalTester $I): void
    {
        $this->whenIAddSkillToPlayer(SkillEnum::MAINTENANCE_CREW);

        $this->thenPlayerShouldHaveTechnicianSpecialistPoints($I);
        $this->thenPlayerShouldHaveGardenSpecialistPoints($I);
        $this->thenPlayerShouldHaveCookSpecialistPoints($I);
    }

    private function whenIAddSkillToPlayer(SkillEnum $skill): void
    {
        $this->addSkillToPlayerService->execute($skill, $this->player);
    }

    private function thenClosedPlayerShouldHaveHumanSkills(array $skills, FunctionalTester $I): void
    {
        $I->assertEquals($skills, $this->player->getPlayerInfo()->getClosedPlayer()->getHumanSkills());
    }

    private function thenPlayerShouldHaveSkill(SkillEnum $skill, FunctionalTester $I): void
    {
        $player = $I->grabEntityFromRepository(Player::class, ['id' => $this->player->getId()]);

        $I->assertTrue($player->hasSkill($skill));
    }

    private function thenDaedalusShouldHaveOnlyHopeModifier(FunctionalTester $I): void
    {
        $I->assertCount(
            expectedCount: 1,
            haystack: $this->daedalus->getModifiers()->filter(
                static fn ($modifier) => $modifier->getModifierConfig()->getName() === 'modifier_for_daedalus_+1moral_on_day_change'
            )
        );
    }

    private function thenPlayerShouldHaveTechnicianSpecialistPoints(FunctionalTester $I): void
    {
        $I->assertTrue($this->player->hasStatus(SkillPointsEnum::ENGINEER_POINTS->toString()));
    }

    private function thenPlayerShouldHaveCookSpecialistPoints(FunctionalTester $I): void
    {
        $I->assertTrue($this->player->hasStatus(SkillPointsEnum::COOK_POINTS->toString()));
    }

    private function thenPlayerShouldHaveGardenSpecialistPoints(FunctionalTester $I): void
    {
        $I->assertTrue($this->player->hasStatus(SkillPointsEnum::GARDEN_POINTS->toString()));
    }

    private function thenPlayerShouldHaveTechnicianModifier(FunctionalTester $I): void
    {
        $I->assertCount(
            expectedCount: 1,
            haystack: $this->player->getModifiers()->filter(
                static fn ($modifier) => $modifier->getModifierConfig()->getName() === 'modifier_technician_double_repair_and_renovate_chance'
            )
        );
    }

    private function thenPlayerShouldHaveItemsInInventory(string $itemName, FunctionalTester $I): void
    {
        $I->assertCount(
            expectedCount: 2,
            haystack: $this->player->getEquipments()->filter(
                static fn ($equipment) => $equipment->getName() === $itemName
            )
        );
    }
}
