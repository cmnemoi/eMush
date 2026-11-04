<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Chat\Service;

use Mush\Chat\Services\ResolveRandomChatElementsService;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Factory\DaedalusFactory;
use Mush\Game\Enum\CharacterEnum;
use Mush\Game\Enum\GameStatusEnum;
use Mush\Game\Service\Random\FakeGetRandomElementsFromArrayService;
use Mush\Game\Service\Random\FakeGetRandomIntegerService;
use Mush\Player\Entity\Player;
use Mush\Player\Factory\PlayerFactory;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ResolveRandomChatElementsServiceTest extends TestCase
{
    private FakeGetRandomIntegerService $getRandomInteger;
    private ResolveRandomChatElementsService $service;
    private Daedalus $daedalus;

    /**
     * @before
     */
    protected function setUp(): void
    {
        $this->getRandomInteger = new FakeGetRandomIntegerService(0);
        $this->service = new ResolveRandomChatElementsService(
            $this->getRandomInteger,
            new FakeGetRandomElementsFromArrayService(),
        );
        $this->daedalus = DaedalusFactory::createDaedalus();
    }

    public function testShouldRollDice(): void
    {
        $this->givenRandomIndexIs(3);

        $message = $this->whenResolving('I roll {d6} and {d100}');

        self::assertEquals('I roll {d6:4} and {d100:4}', $message);
    }

    public function testShouldRollLetters(): void
    {
        $this->givenRandomIndexIs(1);

        $message = $this->whenResolving('{letter} {consonant} {vowel}');

        self::assertEquals('{letter:B} {consonant:C} {vowel:E}', $message);
    }

    public function testShouldRollRockPaperScissors(): void
    {
        $this->givenRandomIndexIs(2);

        $message = $this->whenResolving('{rps}');

        self::assertEquals('{rps:scissors}', $message);
    }

    public function testShouldRollD2(): void
    {
        $this->givenRandomIndexIs(1);

        $message = $this->whenResolving('{d2}');

        self::assertEquals('{d2:tails}', $message);
    }

    public function testShouldDrawCard(): void
    {
        $this->givenRandomIndexIs(13);

        $message = $this->whenResolving('{card}');

        self::assertEquals('{card:ace_hearts}', $message);
    }

    public function testShouldRerollValuesProvidedByPlayer(): void
    {
        $this->givenRandomIndexIs(0);

        $message = $this->whenResolving('{d6:6} {card:king_spades}');

        self::assertEquals('{d6:1} {card:ace_spades}', $message);
    }

    public function testShouldResolveElementsRegardlessOfCase(): void
    {
        $this->givenRandomIndexIs(0);

        $message = $this->whenResolving('{D6} {D2}');

        self::assertEquals('{d6:1} {d2:heads}', $message);
    }

    public function testShouldLeaveUnknownElementsUntouched(): void
    {
        $message = $this->whenResolving('{d7} {d6 } {unknown} {d6');

        self::assertEquals('{d7} {d6 } {unknown} {d6', $message);
    }

    public function testShouldPickCharacterAmongCrew(): void
    {
        $this->givenCrew([CharacterEnum::CHUN, CharacterEnum::KUAN_TI]);
        $this->givenRandomIndexIs(1);

        $message = $this->whenResolving('{char}');

        self::assertEquals('{char:kuan_ti}', $message);
    }

    public function testShouldNotPickDeadCharacter(): void
    {
        $this->givenCrew([CharacterEnum::CHUN, CharacterEnum::KUAN_TI]);
        $this->givenDeadCrewmate(CharacterEnum::CHUN);
        $this->givenRandomIndexIs(0);

        $message = $this->whenResolving('{char}');

        self::assertEquals('{char:kuan_ti}', $message);
    }

    public function testShouldPickSameCharacterForSameIdentifier(): void
    {
        $this->givenCrew([CharacterEnum::CHUN, CharacterEnum::KUAN_TI]);

        $message = $this->whenResolving('{char:1} hugs {char:2}, then {char:1} leaves');

        self::assertEquals('{char:chun} hugs {char:kuan_ti}, then {char:chun} leaves', $message);
    }

    public function testShouldReuseCharactersWhenMoreIdentifiersThanCrewmates(): void
    {
        $this->givenCrew([CharacterEnum::CHUN, CharacterEnum::KUAN_TI]);

        $message = $this->whenResolving('{char:a} {char:b} {char:c}');

        self::assertEquals('{char:chun} {char:kuan_ti} {char:chun}', $message);
    }

    public function testShouldRepickCharacterProvidedByPlayer(): void
    {
        $this->givenCrew([CharacterEnum::CHUN, CharacterEnum::KUAN_TI]);

        $message = $this->whenResolving('{char:kuan_ti}');

        self::assertEquals('{char:chun}', $message);
    }

    public function testShouldLeaveCharacterUnresolvedWithoutAliveCrew(): void
    {
        $message = $this->whenResolving('{char} {char:1}');

        self::assertEquals('{char} {char}', $message);
    }

    private function givenRandomIndexIs(int $index): void
    {
        $this->getRandomInteger->setResult($index);
    }

    /**
     * @param string[] $characters
     */
    private function givenCrew(array $characters): void
    {
        foreach ($characters as $character) {
            PlayerFactory::createPlayerByNameAndDaedalus($character, $this->daedalus);
        }
    }

    private function givenDeadCrewmate(string $character): void
    {
        /** @var Player $player */
        $player = $this->daedalus->getPlayers()->getPlayerByName($character);
        $player->getPlayerInfo()->setGameStatus(GameStatusEnum::FINISHED);
    }

    private function whenResolving(string $message): string
    {
        return $this->service->execute($message, $this->daedalus);
    }
}
