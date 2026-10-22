<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Player\Entity\Collection;

use Mush\Game\Enum\CharacterEnum;
use Mush\Player\Entity\Collection\PlayerCollection;
use Mush\Player\Entity\Player;
use Mush\Player\Factory\PlayerFactory;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class PlayerCollectionTest extends TestCase
{
    public function testSortedByShouldReturnPlayersIndexedInSortedOrder(): void
    {
        $oldestPlayer = $this->givenPlayerCreatedAt(CharacterEnum::ROLAND, '2026-01-01 00:00:00');
        $middlePlayer = $this->givenPlayerCreatedAt(CharacterEnum::RALUCA, '2026-01-02 00:00:00');
        $newestPlayer = $this->givenPlayerCreatedAt(CharacterEnum::CHUN, '2026-01-03 00:00:00');

        $sortedPlayers = $this->whenSortingByCreationDate(new PlayerCollection([$newestPlayer, $oldestPlayer, $middlePlayer]));

        $this->thenPlayersShouldBeIndexedInOrder([$oldestPlayer, $middlePlayer, $newestPlayer], $sortedPlayers);
    }

    private function givenPlayerCreatedAt(string $characterName, string $createdAt): Player
    {
        $player = PlayerFactory::createPlayerByName($characterName);
        $player->setCreatedAt(new \DateTime($createdAt));

        return $player;
    }

    private function whenSortingByCreationDate(PlayerCollection $players): PlayerCollection
    {
        return $players->getSortedBy('createdAt');
    }

    private function thenPlayersShouldBeIndexedInOrder(array $expectedPlayers, PlayerCollection $sortedPlayers): void
    {
        foreach ($expectedPlayers as $index => $expectedPlayer) {
            self::assertSame($expectedPlayer, $sortedPlayers->get($index));
        }
    }
}
