<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Player\Normalizer;

use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\Enum\ShipHighlightEnum;
use Mush\Player\Normalizer\UserShipsHistoryNormalizer;
use Mush\Player\ViewModel\ShipHighlightViewModel;
use Mush\Player\ViewModel\UserShipsHistoryViewModel;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class UserShipsHistoryNormalizerTest extends TestCase
{
    private UserShipsHistoryNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new UserShipsHistoryNormalizer(
            $this->stubTranslationService(
                translations: [
                    'jin_su.name' => 'Jin Su',
                    'assassinated.name' => 'Assassiné',
                    'daedalus_destroyed.name' => 'Daedalus détruit',
                ]
            )
        );
    }

    public function testShouldNormalizeUserShipsHistoryViewModel(): void
    {
        // given
        $viewModel = new UserShipsHistoryViewModel(
            character: 'jin_su',
            dayDeath: 8,
            cycleDeath: 3,
            highlights: [
                new ShipHighlightViewModel(ShipHighlightEnum::MUSH, 4),
                new ShipHighlightViewModel(ShipHighlightEnum::ROCKETS_LAUNCHED, 3),
                new ShipHighlightViewModel(ShipHighlightEnum::TREASURE_HUNT),
            ],
            triumph: 150,
            endCause: 'assassinated',
            shipEndDay: 12,
            shipEndCycle: 5,
            shipEndCause: 'daedalus_destroyed',
            daedalusId: 42,
            playerWasMush: false,
        );

        // when
        $normalized = $this->normalizer->normalize($viewModel, null, ['language' => 'fr']);

        // then
        self::assertEquals([
            'character' => 'jin_su',
            'dayDeath' => 8,
            'cycleDeath' => 3,
            'highlights' => [
                ['key' => 'mush', 'count' => 4],
                ['key' => 'rockets_launched', 'count' => 3],
                ['key' => 'treasure_hunt', 'count' => null],
            ],
            'triumph' => '150 :triumph:',
            'endCause' => 'Assassiné',
            'endCauseKey' => 'assassinated',
            'shipEndDay' => 12,
            'shipEndCycle' => 5,
            'shipEndCauseKey' => 'daedalus_destroyed',
            'isMush' => false,
            'daedalusId' => 42,
        ], $normalized);
    }

    public function testShouldNormalizeUserShipsHistoryViewModelWhenPlayerWasMush(): void
    {
        // given
        $viewModel = new UserShipsHistoryViewModel(
            character: 'jin_su',
            dayDeath: 8,
            cycleDeath: 3,
            highlights: [
                new ShipHighlightViewModel(ShipHighlightEnum::MUSH, 4),
                new ShipHighlightViewModel(ShipHighlightEnum::ROCKETS_LAUNCHED, 3),
                new ShipHighlightViewModel(ShipHighlightEnum::TREASURE_HUNT),
            ],
            triumph: 150,
            endCause: 'assassinated',
            shipEndDay: 12,
            shipEndCycle: 5,
            shipEndCause: 'daedalus_destroyed',
            daedalusId: 42,
            playerWasMush: true,
        );

        // when
        $normalized = $this->normalizer->normalize($viewModel, null, ['language' => 'fr']);

        // then
        self::assertEquals(
            [
                'character' => 'jin_su',
                'dayDeath' => 8,
                'cycleDeath' => 3,
                'highlights' => [
                    ['key' => 'mush', 'count' => 4],
                    ['key' => 'rockets_launched', 'count' => 3],
                    ['key' => 'treasure_hunt', 'count' => null],
                ],
                'triumph' => '150 :triumph_mush:',
                'endCause' => 'Assassiné',
                'endCauseKey' => 'assassinated',
                'shipEndDay' => 12,
                'shipEndCycle' => 5,
                'shipEndCauseKey' => 'daedalus_destroyed',
                'isMush' => true,
                'daedalusId' => 42,
            ],
            $normalized
        );
    }

    private function stubTranslationService(array $translations): TranslationServiceInterface
    {
        return new class($translations) implements TranslationServiceInterface {
            private array $translations;

            public function __construct(array $translations)
            {
                $this->translations = $translations;
            }

            public function translate(string $key, array $parameters, string $domain, ?string $language = null): string
            {
                return $this->translations[$key] ?? '';
            }
        };
    }
}
