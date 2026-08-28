<?php

declare(strict_types=1);

namespace Mush\Status\Normalizer;

use Mush\Daedalus\Entity\Daedalus;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\Entity\Config\CharacterConfig;
use Mush\Status\Entity\Config\StatusConfig;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final class StatusConfigNormalizer implements NormalizerInterface
{
    public function __construct(private TranslationServiceInterface $translationService) {}

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof StatusConfig;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            StatusConfig::class => true,
        ];
    }

    public function normalize($object, ?string $format = null, array $context = []): array
    {
        $character = $this->character($context);
        $daedalus = $this->daedalus($context);

        /** @var StatusConfig $statusConfig */
        $statusConfig = $object;

        return [
            'key' => $statusConfig->getStatusName(),
            'name' => $this->translationService->translate(
                key: $statusConfig->getStatusName() . '.name',
                parameters: [$character->getLogKey() => $character->getName()],
                domain: 'status',
                language: $daedalus->getLanguage()
            ),
            'description' => $this->translationService->translate(
                key: $statusConfig->getStatusName() . '.description',
                parameters: [$character->getLogKey() => $character->getName()],
                domain: 'status',
                language: $daedalus->getLanguage()
            ),
        ];
    }

    private function character(array $context): CharacterConfig
    {
        return $context['character'] ?? $context['currentPlayer']->getCharacterConfig() ?? throw new \RuntimeException('This normalizer requires a character in the context');
    }

    private function daedalus(array $context): Daedalus
    {
        return $context['daedalus'] ?? $context['currentPlayer']->getDaedalus() ?? throw new \RuntimeException('This normalizer requires a daedalus in the context');
    }
}
