<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Player\ViewModel;

use Mush\Player\Enum\ShipHighlightEnum;
use Mush\Player\ViewModel\ShipHighlightViewModel;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ShipHighlightViewModelTest extends TestCase
{
    public function testShouldOnlyHighlightMushAmountForAnUneventfulShip(): void
    {
        // given an uneventful ship
        $row = $this->givenShipRow();

        // when building its highlights
        $highlights = ShipHighlightViewModel::listFromQueryRow($row);

        // then only the Mush amount is highlighted
        self::assertEquals([new ShipHighlightViewModel(ShipHighlightEnum::MUSH, 2)], $highlights);
    }

    public function testShouldHighlightEverythingThatHappenedInDisplayOrder(): void
    {
        // given a ship where everything happened
        $row = $this->givenShipRow([
            'ship_end_day' => 16,
            'spores_extracted' => 7,
            'nb_projects' => 3,
            'nb_researches' => 2,
            'nb_explorations' => 6,
            'plasma_shield_completed' => true,
            'pilgred_completed' => true,
            'rfs_completed' => true,
            'starmap_fragments_found' => 4,
            'mankarog_kill_count' => 1,
            'rocket_launched' => 5,
            'treasure_hunt_completed' => true,
        ]);

        // when building its highlights
        $highlights = ShipHighlightViewModel::listFromQueryRow($row);

        // then every highlight is present, counted ones with their count
        self::assertEquals([
            new ShipHighlightViewModel(ShipHighlightEnum::DAY_15_REACHED),
            new ShipHighlightViewModel(ShipHighlightEnum::MUSH, 2),
            new ShipHighlightViewModel(ShipHighlightEnum::SPORES_EXTRACTED, 7),
            new ShipHighlightViewModel(ShipHighlightEnum::PROJECTS, 3),
            new ShipHighlightViewModel(ShipHighlightEnum::RESEARCHES, 2),
            new ShipHighlightViewModel(ShipHighlightEnum::EXPLORATIONS, 6),
            new ShipHighlightViewModel(ShipHighlightEnum::PLASMA_SHIELD),
            new ShipHighlightViewModel(ShipHighlightEnum::PILGRED),
            new ShipHighlightViewModel(ShipHighlightEnum::RETRO_FUNGAL_SERUM),
            new ShipHighlightViewModel(ShipHighlightEnum::STARMAP_FRAGMENTS, 4),
            new ShipHighlightViewModel(ShipHighlightEnum::MANKAROG_KILLS, 1),
            new ShipHighlightViewModel(ShipHighlightEnum::ROCKETS_LAUNCHED, 5),
            new ShipHighlightViewModel(ShipHighlightEnum::TREASURE_HUNT),
        ], $highlights);
    }

    public function testShouldNotHighlightMushAmountWhenThereWasNoMush(): void
    {
        // given a ship without Mush
        $row = $this->givenShipRow(['mush_amount' => 0]);

        // when building its highlights
        $highlights = ShipHighlightViewModel::listFromQueryRow($row);

        // then nothing is highlighted
        self::assertEmpty($highlights);
    }

    /**
     * @dataProvider provideShouldOnlyHighlightTheHighestDayReachedCases
     */
    public function testShouldOnlyHighlightTheHighestDayReached(int $shipEndDay, ?ShipHighlightEnum $expected): void
    {
        // given a ship without Mush which ended on a given day
        $row = $this->givenShipRow(['mush_amount' => 0, 'ship_end_day' => $shipEndDay]);

        // when building its highlights
        $highlights = ShipHighlightViewModel::listFromQueryRow($row);

        // then only the highest day milestone reached is highlighted
        self::assertEquals($expected === null ? [] : [new ShipHighlightViewModel($expected)], $highlights);
    }

    public static function provideShouldOnlyHighlightTheHighestDayReachedCases(): iterable
    {
        return [
            'day 5' => [5, null],
            'day 14' => [14, null],
            'day 15' => [15, ShipHighlightEnum::DAY_15_REACHED],
            'day 19' => [19, ShipHighlightEnum::DAY_15_REACHED],
            'day 20' => [20, ShipHighlightEnum::DAY_20_REACHED],
            'day 29' => [29, ShipHighlightEnum::DAY_20_REACHED],
            'day 30' => [30, ShipHighlightEnum::DAY_30_REACHED],
            'day 42' => [42, ShipHighlightEnum::DAY_30_REACHED],
        ];
    }

    public function testShouldNormalizeAnUncountedHighlightWithANullCount(): void
    {
        // given an uncounted highlight
        $highlight = new ShipHighlightViewModel(ShipHighlightEnum::PILGRED);

        // when converting it to an array
        $array = $highlight->toArray();

        // then its count is null
        self::assertEquals(['key' => 'pilgred', 'count' => null], $array);
    }

    private function givenShipRow(array $overrides = []): array
    {
        return array_merge([
            'ship_end_day' => 0,
            'mush_amount' => 2,
            'spores_extracted' => 0,
            'nb_projects' => 0,
            'nb_researches' => 0,
            'plasma_shield_completed' => false,
            'pilgred_completed' => false,
            'rfs_completed' => false,
            'nb_explorations' => 0,
            'starmap_fragments_found' => 0,
            'mankarog_kill_count' => 0,
            'rocket_launched' => 0,
            'treasure_hunt_completed' => false,
        ], $overrides);
    }
}
