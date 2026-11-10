<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Player\Service;

use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Factory\DaedalusFactory;
use Mush\Game\Enum\CharacterEnum;
use Mush\Game\Service\Random\FakeGetRandomElementsFromArrayService;
use Mush\Player\Entity\Config\CharacterConfigCollection;
use Mush\Player\Exception\CharacterNotAvailableException;
use Mush\Player\Factory\PlayerFactory;
use Mush\Player\Service\ResolveCharacterToEmbodyService;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ResolveCharacterToEmbodyServiceTest extends TestCase
{
    private ResolveCharacterToEmbodyService $resolveCharacterToEmbody;

    /**
     * @before
     */
    protected function setUp(): void
    {
        $this->resolveCharacterToEmbody = new ResolveCharacterToEmbodyService(new FakeGetRandomElementsFromArrayService());
    }

    public function testShouldKeepRequestedCharacterWhenStillAvailable(): void
    {
        $daedalus = $this->givenDaedalusOffering([CharacterEnum::ANDIE, CharacterEnum::CHUN]);

        $character = $this->resolveCharacterToEmbody->execute($daedalus, CharacterEnum::CHUN);

        self::assertSame(CharacterEnum::CHUN, $character);
    }

    public function testShouldRefuseRequestedCharacterAlreadyEmbodied(): void
    {
        $daedalus = $this->givenDaedalusOffering([CharacterEnum::ANDIE, CharacterEnum::CHUN]);
        PlayerFactory::createPlayerByNameAndDaedalus(CharacterEnum::CHUN, $daedalus);

        $this->expectException(CharacterNotAvailableException::class);

        $this->resolveCharacterToEmbody->execute($daedalus, CharacterEnum::CHUN);
    }

    public function testShouldRefuseRequestedCharacterNotPartOfTheCrew(): void
    {
        $daedalus = $this->givenDaedalusOffering([CharacterEnum::ANDIE, CharacterEnum::DEREK]);

        $this->expectException(CharacterNotAvailableException::class);

        $this->resolveCharacterToEmbody->execute($daedalus, CharacterEnum::CHAO);
    }

    public function testShouldChooseRandomCharacterOnlyAmongTheCrew(): void
    {
        $daedalus = $this->givenDaedalusOffering([CharacterEnum::DEREK]);

        $character = $this->resolveCharacterToEmbody->execute($daedalus, CharacterEnum::RANDOM);

        self::assertSame(CharacterEnum::DEREK, $character);
    }

    public function testShouldChooseRandomCharacterAmongThoseStillAvailable(): void
    {
        $daedalus = $this->givenDaedalusOffering([CharacterEnum::ANDIE, CharacterEnum::CHUN]);
        PlayerFactory::createPlayerByNameAndDaedalus(CharacterEnum::ANDIE, $daedalus);

        $character = $this->resolveCharacterToEmbody->execute($daedalus, CharacterEnum::RANDOM);

        self::assertSame(CharacterEnum::CHUN, $character);
    }

    public function testShouldRefuseRandomCharacterWhenAllAreEmbodied(): void
    {
        $daedalus = $this->givenDaedalusOffering([CharacterEnum::ANDIE]);
        PlayerFactory::createPlayerByNameAndDaedalus(CharacterEnum::ANDIE, $daedalus);

        $this->expectException(CharacterNotAvailableException::class);

        $this->resolveCharacterToEmbody->execute($daedalus, CharacterEnum::RANDOM);
    }

    private function givenDaedalusOffering(array $characters): Daedalus
    {
        $daedalus = DaedalusFactory::createDaedalus();
        $charactersConfig = $daedalus->getGameConfig()->getCharactersConfig();

        $daedalus->setAvailableCharacters(new CharacterConfigCollection(
            array_map(static fn (string $character) => $charactersConfig->getByNameOrThrow($character), $characters)
        ));

        return $daedalus;
    }
}
