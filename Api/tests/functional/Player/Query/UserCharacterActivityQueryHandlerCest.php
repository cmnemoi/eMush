<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Mush\Achievement\Entity\Statistic;
use Mush\Achievement\Enum\StatisticEnum;
use Mush\Achievement\Repository\StatisticConfigRepositoryInterface;
use Mush\Achievement\Repository\StatisticRepositoryInterface;
use Mush\Game\Enum\CharacterEnum;
use Mush\Game\Enum\LanguageEnum;
use Mush\Player\ViewModel\CharacterActivityViewModel;
use Mush\Skill\Enum\SkillEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class UserCharacterActivityQueryHandlerCest extends AbstractFunctionalTest
{
    private UserCharacterActivityQueryHandler $queryHandler;
    private StatisticConfigRepositoryInterface $statisticConfigRepository;
    private StatisticRepositoryInterface $statisticRepository;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);

        $this->queryHandler = $I->grabService(UserCharacterActivityQueryHandler::class);
        $this->statisticConfigRepository = $I->grabService(StatisticConfigRepositoryInterface::class);
        $this->statisticRepository = $I->grabService(StatisticRepositoryInterface::class);
    }

    public function shouldReturnMostPlayedCharacterFirstWithMushAsACharacter(FunctionalTester $I): void
    {
        // given Kuan Ti played 10 cycles as Kuan Ti and 20 as Mush
        $this->givenKuanTiHasCycleStatistic(StatisticEnum::KUAN_TI, 10);
        $this->givenKuanTiHasCycleStatistic(StatisticEnum::MUSH_CYCLES, 20);

        // given Kuan Ti picked human and Mush skills in a finished game
        $this->givenKuanTiPickedSkillsInAGame([SkillEnum::TECHNICIAN, SkillEnum::CONCEPTOR, SkillEnum::SABOTEUR], finished: true, I: $I);

        // when
        $result = $this->whenGettingKuanTiCharacterActivity();

        // then Mush comes first, then Kuan Ti
        $I->assertEquals([CharacterEnum::MUSH, CharacterEnum::KUAN_TI], [$result[0]->character, $result[1]->character]);
        $I->assertEquals([20, 0], [$result[0]->cycles, $result[0]->ships]);
        $I->assertEquals([10, 1], [$result[1]->cycles, $result[1]->ships]);
        $I->assertEquals(['saboteur' => 1], $this->pickedSkills($result, CharacterEnum::MUSH));
        $I->assertEquals(['conceptor' => 1, 'technician' => 1], $this->pickedSkills($result, CharacterEnum::KUAN_TI));
    }

    public function shouldListUnpickedSkillsOfTheCharacterAfterPickedOnesInAlphabeticalOrder(FunctionalTester $I): void
    {
        // given Kuan Ti picked Technician in a finished game
        $this->givenKuanTiPickedSkillsInAGame([SkillEnum::TECHNICIAN], finished: true, I: $I);

        // when
        $result = $this->whenGettingKuanTiCharacterActivity();

        // then every Kuan Ti skill is listed, Technician first and the others with 0 picks in alphabetical order
        $kuanTiSkillList = $this->kuanTi->getCharacterConfig()->getSkillConfigs()->map(static fn ($skillConfig) => $skillConfig->getName()->value)->toArray();
        $unpickedSkills = array_values(array_diff($kuanTiSkillList, ['technician']));
        sort($unpickedSkills);

        $I->assertEquals(
            ['technician' => 1, ...array_fill_keys($unpickedSkills, 0)],
            $this->activityOf($result, CharacterEnum::KUAN_TI)->skills,
        );

        // then Mush lists every Mush skill
        $I->assertCount(SkillEnum::getMushSkills()->count(), $this->activityOf($result, CharacterEnum::MUSH)->skills);
    }

    public function shouldListMushFirstEvenWhenNotPlayed(FunctionalTester $I): void
    {
        // given Kuan Ti only played Kuan Ti
        $this->givenKuanTiHasCycleStatistic(StatisticEnum::KUAN_TI, 10);

        // when
        $result = $this->whenGettingKuanTiCharacterActivity();

        // then Mush comes first, then Kuan Ti
        $I->assertEquals([CharacterEnum::MUSH, CharacterEnum::KUAN_TI], [$result[0]->character, $result[1]->character]);
    }

    public function shouldListUnplayedCharactersWithZeroCyclesInAlphabeticalOrder(FunctionalTester $I): void
    {
        // given Kuan Ti only played Kuan Ti
        $this->givenKuanTiHasCycleStatistic(StatisticEnum::KUAN_TI, 10);

        // when
        $result = $this->whenGettingKuanTiCharacterActivity();

        // then every playable character and Mush are listed
        $I->assertCount(\count(CharacterEnum::getAllPlayable()) + 1, $result);

        // then unplayed characters come after Mush and Kuan Ti, with 0 cycles, in alphabetical order
        $unplayed = \array_slice($result, 2);
        $unplayedCharacters = array_map(static fn (CharacterActivityViewModel $activity) => $activity->character, $unplayed);
        $sortedUnplayedCharacters = $unplayedCharacters;
        sort($sortedUnplayedCharacters);

        $I->assertEquals(CharacterEnum::KUAN_TI, $result[1]->character);
        $I->assertEquals([0], array_values(array_unique(array_map(static fn (CharacterActivityViewModel $activity) => $activity->cycles, $unplayed))));
        $I->assertEquals($sortedUnplayedCharacters, $unplayedCharacters);
    }

    public function shouldCountAShipPlayedAsMushForTheCharacterAndForMush(FunctionalTester $I): void
    {
        // given Kuan Ti played a finished game as Mush
        $this->kuanTi->getPlayerInfo()->getClosedPlayer()->setIsMush(true);
        $this->givenKuanTiPickedSkillsInAGame([], finished: true, I: $I);

        // when
        $result = $this->whenGettingKuanTiCharacterActivity();

        // then the ship counts for both Kuan Ti and Mush
        $ships = array_column(array_map(static fn (CharacterActivityViewModel $activity) => (array) $activity, $result), 'ships', 'character');
        $I->assertEquals(1, $ships[CharacterEnum::KUAN_TI]);
        $I->assertEquals(1, $ships[CharacterEnum::MUSH]);
    }

    public function shouldOnlyCountSkillsTheCharacterCanPick(FunctionalTester $I): void
    {
        // given Kuan Ti got his own Technician skill and Pilot, which is not in his skill list (e.g. from a mage book)
        $this->givenKuanTiPickedSkillsInAGame([SkillEnum::TECHNICIAN, SkillEnum::PILOT], finished: true, I: $I);

        // when
        $result = $this->whenGettingKuanTiCharacterActivity();

        // then only Technician is counted
        $I->assertEquals(['technician' => 1], $this->pickedSkills($result, CharacterEnum::KUAN_TI));
    }

    public function shouldIgnoreSkillsOfUnfinishedGames(FunctionalTester $I): void
    {
        // given Kuan Ti picked a skill in a game that is not finished
        $this->givenKuanTiPickedSkillsInAGame([SkillEnum::TECHNICIAN], finished: false, I: $I);

        // when
        $result = $this->whenGettingKuanTiCharacterActivity();

        // then Kuan Ti is listed without any picked skill
        $I->assertEquals([0, 0], [$this->activityOf($result, CharacterEnum::KUAN_TI)->cycles, $this->activityOf($result, CharacterEnum::KUAN_TI)->ships]);
        $I->assertEquals([], $this->pickedSkills($result, CharacterEnum::KUAN_TI));
    }

    /**
     * @param CharacterActivityViewModel[] $result
     */
    private function activityOf(array $result, string $character): CharacterActivityViewModel
    {
        return current(array_filter($result, static fn (CharacterActivityViewModel $activity) => $activity->character === $character));
    }

    /**
     * @param CharacterActivityViewModel[] $result
     *
     * @return array<string, int>
     */
    private function pickedSkills(array $result, string $character): array
    {
        return array_filter($this->activityOf($result, $character)->skills, static fn (int $count) => $count > 0);
    }

    private function givenKuanTiHasCycleStatistic(StatisticEnum $statistic, int $cycles): void
    {
        $this->statisticRepository->save(new Statistic(
            config: $this->statisticConfigRepository->findOneByName($statistic),
            userId: $this->kuanTi->getUser()->getId(),
            count: $cycles,
        ));
    }

    /**
     * @param SkillEnum[] $skills
     */
    private function givenKuanTiPickedSkillsInAGame(array $skills, bool $finished, FunctionalTester $I): void
    {
        $closedDaedalus = $this->daedalus->getDaedalusInfo()->getClosedDaedalus();
        if ($finished) {
            $closedDaedalus->setFinishedAt(new \DateTime());
        }

        $closedPlayer = $this->kuanTi->getPlayerInfo()->getClosedPlayer();
        $closedPlayer->setClosedDaedalus($closedDaedalus);
        foreach ($skills as $skill) {
            $closedPlayer->recordSkill($skill);
        }
        $I->haveInRepository($closedPlayer);
    }

    /**
     * @return CharacterActivityViewModel[]
     */
    private function whenGettingKuanTiCharacterActivity(): array
    {
        return $this->queryHandler->execute(new UserCharacterActivityQuery(
            userId: $this->kuanTi->getUser()->getUserId(),
            language: LanguageEnum::FRENCH,
        ));
    }
}
