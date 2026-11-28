<?php

declare(strict_types=1);

namespace Mush\Chat\Normalizer;

use Mush\Chat\Entity\Tip;
use Mush\Game\Service\TranslationServiceInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class TipNormalizer implements NormalizerInterface
{
    public function __construct(
        private TranslationServiceInterface $translationService
    ) {}

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof Tip;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            Tip::class => true,
        ];
    }

    public function normalize($object, ?string $format = null, array $context = []): array
    {
        /** @var Tip $tip */
        $tip = $object;
        $language = $tip->getPlayer()->getLanguage();

        return [
            'title' => $this->translationService->translate($tip->getTranslationKey() . '.title', [], 'tips', $language),
            'elements' => explode('//', $this->translationService->translate($tip->getTranslationKey() . '.description', [], 'tips', $language)),
            'type' => $tip->getType(),
        ];
    }
}
