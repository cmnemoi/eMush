<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Disease\Normalizer;

use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Mush\Disease\Entity\PlayerDisease;
use Mush\Disease\Enum\DiseaseEnum;
use Mush\Disease\Enum\DisorderEnum;
use Mush\Disease\Enum\MedicalConditionTypeEnum;
use Mush\Disease\Normalizer\DiseaseNormalizer;
use Mush\Disease\Service\PlayerDiseaseServiceInterface;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class DiseaseNormalizerCest extends AbstractFunctionalTest
{
    private DiseaseNormalizer $diseaseNormalizer;
    private PlayerDiseaseServiceInterface $playerDiseaseService;
    private PlayerDisease $playerDisease;
    private TranslationServiceInterface $translationService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->diseaseNormalizer = $I->grabService(DiseaseNormalizer::class);
        $this->playerDiseaseService = $I->grabService(PlayerDiseaseServiceInterface::class);
        $this->translationService = $I->grabService(TranslationServiceInterface::class);
    }

    #[DataProvider('shouldNormalizeDiseaseDataProvider')]
    public function shouldNormalizeDisease(FunctionalTester $I, Example $example): void
    {
        $this->givenADisease($example);

        $actualNormalizedDisease = $this->whenInormalizeTheDisease();

        $this->thenTheNormalizedDiseaseIsAsExpected(
            $actualNormalizedDisease,
            $this->expectedNormalizedDisease($example),
            $I
        );
    }

    private function givenADisease(Example $example): void
    {
        $this->playerDisease = $this->playerDiseaseService->createDiseaseFromName(
            diseaseName: $example['diseaseKey'],
            player: $this->player,
            reasons: []
        );
    }

    private function whenInormalizeTheDisease(): array
    {
        return $this->diseaseNormalizer->normalize($this->playerDisease, format: null, context: ['currentPlayer' => $this->player]);
    }

    private function thenTheNormalizedDiseaseIsAsExpected(array $actualNormalizedDisease, array $expectedNormalizedDisease, FunctionalTester $I): void
    {
        // check normalized key, name and type are good
        $I->assertEquals(
            expected: $expectedNormalizedDisease['key'],
            actual: $actualNormalizedDisease['key']
        );
        $I->assertEquals(
            expected: $this->translationService->translate($expectedNormalizedDisease['name'], [], 'disease', 'fr'),
            actual: $actualNormalizedDisease['name']
        );
        $I->assertEquals(
            expected: $expectedNormalizedDisease['type'],
            actual: $actualNormalizedDisease['type']
        );

        // we verify that all modifiers are in the description
        foreach ($this->playerDisease->getAllModifierConfigs() as $modifier) {
            $expectedString = $this->translationService->translate($modifier->getTranslationKey() . '.description', $modifier->getTranslationParameters(), 'modifiers', 'fr');

            $I->assertStringContainsString($expectedString, $actualNormalizedDisease['description']);
        }

        // we verify the translated description of the disease is in the description
        $expectedDescription = $this->translationService->translate($expectedNormalizedDisease['description'], [], 'disease', 'fr');

        $I->assertStringContainsString($expectedDescription, $actualNormalizedDisease['description']);

        // if physical disease we make sure the expected length is in the description too
        if ($this->playerDisease->isAPhysicalDisease()) {
            $length = $this->playerDisease->getDiseaseConfig()->getDuration();

            $expectedDuration = $this->translationService->translate('disease_length', ['min' => $length[0], 'max' => $length[1]], 'disease', 'fr');

            $I->assertStringContainsString($expectedDuration, $actualNormalizedDisease['description']);
        }
    }

    private function expectedNormalizedDisease(Example $example): array
    {
        return [
            'key' => $example['diseaseKey'],
            'name' => $example['diseaseName'],
            'type' => $example['diseaseType'],
            'description' => $example['diseaseDescription'],
        ];
    }

    private function shouldNormalizeDiseaseDataProvider(): array
    {
        return [
            'flu' => [
                'diseaseKey' => DiseaseEnum::FLU->toString(),
                'diseaseName' => DiseaseEnum::FLU->toString() . '.name',
                'diseaseType' => MedicalConditionTypeEnum::DISEASE,
                'diseaseDescription' => DiseaseEnum::FLU->toString() . '.description',
            ],
            'agoraphobia' => [
                'diseaseKey' => DisorderEnum::AGORAPHOBIA->toString(),
                'diseaseName' => DisorderEnum::AGORAPHOBIA->toString() . '.name',
                'diseaseType' => MedicalConditionTypeEnum::DISORDER,
                'diseaseDescription' => DisorderEnum::AGORAPHOBIA->toString() . '.description',
            ],
            'gastroenteritis' => [
                'diseaseKey' => DiseaseEnum::GASTROENTERIS->toString(),
                'diseaseName' => DiseaseEnum::GASTROENTERIS->toString() . '.name',
                'diseaseType' => MedicalConditionTypeEnum::DISEASE,
                'diseaseDescription' => DiseaseEnum::GASTROENTERIS->toString() . '.description',
            ],
            'paranoia' => [
                'diseaseKey' => DisorderEnum::PARANOIA->toString(),
                'diseaseName' => DisorderEnum::PARANOIA->toString() . '.name',
                'diseaseType' => MedicalConditionTypeEnum::DISORDER,
                'diseaseDescription' => DisorderEnum::PARANOIA->toString() . '.description',
            ],
        ];
    }
}
