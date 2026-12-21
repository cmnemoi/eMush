<?php

declare(strict_types=1);

namespace Mush\Disease\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Mush\Disease\ConfigData\ConsumableDiseaseConfigData;
use Mush\Disease\Entity\Config\ConsumableDiseaseConfig;
use Mush\Disease\Entity\Config\DiseaseCauseConfig;
use Mush\Game\DataFixtures\GameConfigFixtures;
use Mush\Game\Entity\GameConfig;

class ConsumableDiseaseConfigFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        /** @var GameConfig $gameConfig */
        $gameConfig = $this->getReference(GameConfigFixtures::DEFAULT_GAME_CONFIG);

        foreach (ConsumableDiseaseConfigData::$dataArray as $consumableDiseaseConfigData) {
            $consumableDiseaseConfig = new ConsumableDiseaseConfig();

            $consumableDiseaseConfig
                ->setName($consumableDiseaseConfigData['name'])
                ->setCauseName($consumableDiseaseConfigData['causeName'])
                ->setDiseasesChances($consumableDiseaseConfigData['diseasesChances'])
                ->setDiseasesDelayMin($consumableDiseaseConfigData['diseasesDelayMin'])
                ->setDiseasesDelayLength($consumableDiseaseConfigData['diseasesDelayLength'])
                ->setEffectNumber($consumableDiseaseConfigData['effectNumber'])
                ->setHealthyFood($consumableDiseaseConfigData['healthyFood']);

            if ($consumableDiseaseConfigData['diseaseCause'] !== null) {
                /** @var ?DiseaseCauseConfig $cause */
                $cause = $this->getReference($consumableDiseaseConfigData['diseaseCause'] . '_cause');
                if ($cause === null) {
                    throw new \Exception("Disease cause config {$consumableDiseaseConfigData['diseaseCause']} set by {$consumableDiseaseConfig->getName()} do not exist.(fixture)");
                }
                $consumableDiseaseConfig->setDiseasesName($cause->getDiseases()->toArray());
            }

            $manager->persist($consumableDiseaseConfig);
            $gameConfig->addConsumableDiseaseConfig($consumableDiseaseConfig);
        }
        $manager->persist($gameConfig);
        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            GameConfigFixtures::class,
            DiseaseCausesConfigFixtures::class,
        ];
    }
}
