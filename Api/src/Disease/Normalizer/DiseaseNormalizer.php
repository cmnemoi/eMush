<?php

declare(strict_types=1);

namespace Mush\Disease\Normalizer;

use Mush\Disease\Entity\Config\DiseaseConfig;
use Mush\Disease\Entity\PlayerDisease;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Modifier\Entity\Config\VariableEventModifierConfig;
use Mush\Player\Entity\Player;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class DiseaseNormalizer implements NormalizerInterface
{
    private TranslationServiceInterface $translationService;

    public function __construct(
        TranslationServiceInterface $translationService
    ) {
        $this->translationService = $translationService;
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof PlayerDisease;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            PlayerDisease::class => false,
        ];
    }

    public function normalize($object, ?string $format = null, array $context = []): array
    {
        /** @var Player $currentPlayer */
        $currentPlayer = $context['currentPlayer'];

        /** @var DiseaseConfig $diseaseConfig */
        $diseaseConfig = $object->getDiseaseConfig();

        $language = $currentPlayer->getDaedalus()->getLanguage();

        $description = $this->translationService->translate(
            "{$diseaseConfig->getDiseaseName()}.description",
            [],
            'disease',
            $language
        );

        $description = $this->getModifierEffects($object, $description, $language);
        $description = $this->getLength($object, $description, $language);
        $description = $this->getMedicationEffect($object, $description, $language);

        return [
            'key' => $diseaseConfig->getDiseaseName(),
            'name' => $this->translationService->translate(
                $diseaseConfig->getDiseaseName() . '.name',
                [],
                'disease',
                $language
            ),
            'type' => $diseaseConfig->getType(),
            'description' => $description,
            'medicated' => $object->hasReceivedMedication(),
        ];
    }

    private function getModifierEffects(PlayerDisease $disease, string $description, string $language): string
    {
        $effects = [];

        /** @var VariableEventModifierConfig $modifierConfig */
        foreach ($disease->getModifierConfigs() as $modifierConfig) {
            $key = $modifierConfig->getTranslationKey();
            $parameters = $modifierConfig->getTranslationParameters();

            $effect = $this->translationService->translate(
                $key . '.description',
                $parameters,
                'modifiers',
                $language
            );

            if (!\in_array($effect, $effects, true)) {
                $effects[] = $effect;
                $description = $description . '// :point: ' . $effect;
            }
        }

        return $description;
    }

    private function getMedicationEffect(PlayerDisease $disease, string $description, string $language): string
    {
        if ($disease->hasReceivedMedication() === false) {
            return $description;
        }
        $key = 'disease_medicated';

        $medicationTakenText = $this->translationService->translate(
            $key,
            [],
            'disease',
            $language
        );

        return $description .= $medicationTakenText;
    }

    private function getLength(PlayerDisease $disease, string $description, string $language): string
    {
        if ($disease->isAPhysicalDisease() === false) {
            return $description;
        }
        $key = 'disease_length';
        $length = $disease->getDiseaseConfig()->getDuration();

        $medicationTakenText = $this->translationService->translate(
            $key,
            ['min' => $length[0], 'max' => $length[1]],
            'disease',
            $language
        );

        return $description .= $medicationTakenText;
    }
}
