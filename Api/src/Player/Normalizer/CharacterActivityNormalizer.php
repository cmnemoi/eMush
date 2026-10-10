<?php

declare(strict_types=1);

namespace Mush\Player\Normalizer;

use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\ViewModel\CharacterActivityViewModel;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final readonly class CharacterActivityNormalizer implements NormalizerInterface
{
    public function __construct(private TranslationServiceInterface $translationService) {}

    public function supportsNormalization(mixed $data, ?string $format = null): bool
    {
        return $data instanceof CharacterActivityViewModel;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [CharacterActivityViewModel::class => true];
    }

    public function normalize(mixed $object, ?string $format = null, array $context = []): array
    {
        /** @var CharacterActivityViewModel $object */
        $language = $this->getLanguageFromContext($context);

        return [
            'character' => $object->character,
            'cycles' => $object->cycles,
            'ships' => $object->ships,
            'skills' => array_map(
                fn (string $skill, int $count) => [
                    'key' => $skill,
                    'name' => $this->translationService->translate(
                        key: \sprintf('%s.name', $skill),
                        parameters: [],
                        domain: 'skill',
                        language: $language,
                    ),
                    'count' => $count,
                ],
                array_keys($object->skills),
                $object->skills,
            ),
        ];
    }

    private function getLanguageFromContext(array $context): string
    {
        if (isset($context['language'])) {
            return $context['language'];
        }

        throw new \RuntimeException('The language is not set in the context');
    }
}
