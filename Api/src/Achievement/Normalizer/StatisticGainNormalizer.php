<?php

declare(strict_types=1);

namespace Mush\Achievement\Normalizer;

use Mush\Achievement\Repository\StatisticConfigRepositoryInterface;
use Mush\Achievement\ValueObject\StatisticGain;
use Mush\Game\Service\TranslationServiceInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final class StatisticGainNormalizer implements NormalizerInterface
{
    public function __construct(
        private StatisticConfigRepositoryInterface $statisticConfigRepository,
        private TranslationServiceInterface $translationService
    ) {}

    public function supportsNormalization(mixed $data, ?string $format = null)
    {
        return $data instanceof StatisticGain;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            StatisticGain::class => true,
        ];
    }

    public function normalize($object, ?string $format = null, array $context = []): array
    {
        /** @var StatisticGain $statisticGain */
        $statisticGain = $object;
        $key = $statisticGain->getStatisticKey()->value;
        $language = $context['language'];
        $statisticConfig = $this->statisticConfigRepository->findOneByName($statisticGain->getStatisticKey());

        return [
            'key' => $key,
            'name' => $this->translationService->translate(
                key: \sprintf('%s.name', $key),
                parameters: ['gender' => 'other'],
                domain: 'statistics',
                language: $language,
            ),
            'description' => $this->translationService->translate(
                key: \sprintf('%s.description', $key),
                parameters: ['gender' => 'other'],
                domain: 'statistics',
                language: $language,
            ),
            'isRare' => $statisticConfig->isRare(),
            'strategy' => $statisticConfig->getStrategy()->value,
            'existing' => $statisticGain->getExisting(),
            'count' => $statisticGain->getCount(),
        ];
    }
}
