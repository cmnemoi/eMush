<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Player\Normalizer;

use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\Normalizer\CharacterActivityNormalizer;
use Mush\Player\ViewModel\CharacterActivityViewModel;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class CharacterActivityNormalizerTest extends TestCase
{
    public function testShouldNormalizeWithTranslatedSkillsInOrder(): void
    {
        $normalizer = new CharacterActivityNormalizer($this->stubTranslationService([
            'pilot.name' => 'Pilote',
            'technician.name' => 'Technicien',
        ]));

        $normalized = $normalizer->normalize(
            new CharacterActivityViewModel(character: 'kuan_ti', cycles: 10, ships: 4, skills: ['pilot' => 3, 'technician' => 1]),
            null,
            ['language' => 'fr'],
        );

        self::assertSame([
            'character' => 'kuan_ti',
            'cycles' => 10,
            'ships' => 4,
            'skills' => [
                ['key' => 'pilot', 'name' => 'Pilote', 'count' => 3],
                ['key' => 'technician', 'name' => 'Technicien', 'count' => 1],
            ],
        ], $normalized);
    }

    private function stubTranslationService(array $translations): TranslationServiceInterface
    {
        return new class($translations) implements TranslationServiceInterface {
            public function __construct(private array $translations) {}

            public function translate(string $key, array $parameters, string $domain, ?string $language = null): string
            {
                return $this->translations[$key] ?? '';
            }
        };
    }
}
