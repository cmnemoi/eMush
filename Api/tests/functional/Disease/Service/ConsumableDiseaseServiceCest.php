<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Disease\Service;

use Mush\Disease\Entity\ConsumableDiseaseAttribute;
use Mush\Disease\Enum\DiseaseEnum;
use Mush\Disease\Service\ConsumableDiseaseServiceInterface;
use Mush\Equipment\Enum\GameDrugEnum;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class ConsumableDiseaseServiceCest extends AbstractFunctionalTest
{
    private ConsumableDiseaseServiceInterface $consumableDiseaseService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->consumableDiseaseService = $I->grabService(ConsumableDiseaseServiceInterface::class);
    }

    public function allDiseasesAreCuredByOneMedication(FunctionalTester $I): void
    {
        // first we gather the name of all medication and diseases
        $medications = [];
        foreach (GameDrugEnum::getAll() as $medicationName) {
            $medications[$medicationName] = false;
        }

        $diseases = [];
        foreach (DiseaseEnum::cases() as $diseaseName) {
            $diseases[$diseaseName->toString()] = false;
        }

        // next we generate the cures effects
        $this->consumableDiseaseService->generateCureEffectsForMedication($this->daedalus);

        // we grab all consumable diseases for medications
        $consumableDiseases = $this->consumableDiseaseService->getConsumableDiseasesForMedication($this->daedalus);

        // we check first that they have a corresponding medication. Then that they received at least one disease to cure.
        foreach ($consumableDiseases as $config) {
            if (\array_key_exists($config->getName(), $medications) === false) {
                $I->fail("{$config->getName()} is not an existing medication.");
            }

            if ($config->getCures()->isEmpty()) {
                $I->fail("{$config->getName()} did not receive any disease to cure.");
            }

            // We also set to true the medication in the array for later
            $medications[$config->getName()] = true;

            // we do the same for each cure effect.
            /** @var ConsumableDiseaseAttribute $cure */
            foreach ($config->getCures() as $cure) {
                if (\array_key_exists($cure->getDisease(), $diseases) === false) {
                    $I->fail("{$cure->getDisease()} is not an existing disease.");
                }
                $diseases[$cure->getDisease()] = true;
            }
        }

        // and finally we verify that each medication had a ConsumableDisease by making sure none are still set to false in the array. We do the same for the diseases, they should all had a medication to cure them.
        foreach ($medications as $name => $value) {
            if ($value === false) {
                $I->fail("{$name} did not get a ConsumableDisease.");
            }
        }

        foreach ($diseases as $name => $value) {
            if ($value === false) {
                $I->fail("{$name} was not assigned to a medication.");
            }
        }
    }
}
