<?php

declare(strict_types=1);

namespace Mush\Tests\functional\Disease\Service;

use Mush\Disease\Entity\Config\ConsumableDiseaseConfig;
use Mush\Disease\Entity\ConsumableDiseaseAttribute;
use Mush\Disease\Enum\DiseaseEnum;
use Mush\Disease\Service\ConsumableDiseaseService;
use Mush\Disease\Service\ConsumableDiseaseServiceInterface;
use Mush\Equipment\Enum\GameDrugEnum;
use Mush\Game\Service\Random\FakeGetRandomIntegerService;
use Mush\Tests\AbstractFunctionalTest;
use Mush\Tests\FunctionalTester;

/**
 * @internal
 */
final class ConsumableDiseaseServiceCest extends AbstractFunctionalTest
{
    private ConsumableDiseaseService $consumableDiseaseService;

    public function _before(FunctionalTester $I): void
    {
        parent::_before($I);
        $this->consumableDiseaseService = $I->grabService(ConsumableDiseaseServiceInterface::class);
    }

    public function testConsumableDiseaseCreation(FunctionalTester $I): void
    {
        // we grab a consumable config
        $kubinusConsumableConfig = $I->grabEntityFromRepository(ConsumableDiseaseConfig::class, ['causeName' => 'kubinus']);

        // reminder for proba collection : First is value, second is weight.
        // we set a pre selected list of disease
        $diseasesName = [DiseaseEnum::COLD->toString() => 10, DiseaseEnum::SPACE_RABIES->toString() => 10, DiseaseEnum::FLU->toString() => 10];
        $kubinusConsumableConfig->setDiseasesName($diseasesName);

        // we set a pre selected list of delay and chance
        $delayMin = [1 => 10, 3 => 10];
        $kubinusConsumableConfig->setDiseasesDelayMin($delayMin);

        $delayLength = [10 => 10, 20 => 10];
        $kubinusConsumableConfig->setDiseasesDelayLength($delayLength);

        $diseaseChance = [100 => 10, 50 => 10];
        $kubinusConsumableConfig->setDiseasesChances($diseaseChance);

        // one to two diseases
        $effectNumbers = [1 => 10, 2 => 10];
        $kubinusConsumableConfig->setEffectNumber($effectNumbers);

        // we inject a fake random int service to garentee having a healthy food status
        $fakeRandomService = new FakeGetRandomIntegerService(0);
        $this->consumableDiseaseService->setGetRandomIntegerService($fakeRandomService);

        // make sure we have a clean slate to generate new ones
        $this->consumableDiseaseService->removeAllConsumableDisease($this->daedalus);

        // when we create the consumable disease
        $kubinusConfig = $this->consumableDiseaseService->createConsumableDiseases('kubinus', $this->daedalus);

        if ($kubinusConfig === null) {
            $I->fail('Should have created a consumable disease for the kubinus');
        }

        $I->assertTrue($kubinusConfig->getHealthyDuration() > 0, 'No healthy food duration was set');

        $diseasesEffects = $kubinusConfig->getDiseases();
        $I->assertTrue(\array_key_exists($diseasesEffects->count(), $effectNumbers), 'Invalid number of disease.');

        // we check all possible values that should have been set for all diseases
        /** @var ConsumableDiseaseAttribute $disease */
        foreach ($diseasesEffects as $disease) {
            $I->assertTrue(\array_key_exists($disease->getDisease(), $diseasesName), 'Wrong disease created.');
            $I->assertTrue(\array_key_exists($disease->getDelayMin(), $delayMin), 'Wrong delay min created.');
            $I->assertTrue(\array_key_exists($disease->getDelayLength(), $delayLength), 'Wrong delay length created.');
            $I->assertTrue(\array_key_exists($disease->getRate(), $diseaseChance), 'Wrong disease rate created.');
        }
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
