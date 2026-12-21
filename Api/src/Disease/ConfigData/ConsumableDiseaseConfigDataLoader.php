<?php

declare(strict_types=1);

namespace Mush\Disease\ConfigData;

use Doctrine\ORM\EntityManagerInterface;
use Mush\Disease\Entity\Config\ConsumableDiseaseConfig;
use Mush\Disease\Entity\Config\DiseaseCauseConfig;
use Mush\Disease\Repository\ConsumableDiseaseConfigRepository;
use Mush\Disease\Repository\DiseaseCauseConfigRepository;
use Mush\Game\ConfigData\ConfigDataLoader;

class ConsumableDiseaseConfigDataLoader extends ConfigDataLoader
{
    public function __construct(
        EntityManagerInterface $entityManager,
        private ConsumableDiseaseConfigRepository $consumableDiseaseConfigRepository,
        private DiseaseCauseConfigRepository $diseaseCauseConfigRepository,
    ) {
        parent::__construct($entityManager);
    }

    public function loadConfigsData(): void
    {
        foreach (ConsumableDiseaseConfigData::$dataArray as $consumableDiseaseConfigData) {
            /** @var ?ConsumableDiseaseConfig $consumableDiseaseConfig */
            $consumableDiseaseConfig = $this->consumableDiseaseConfigRepository->findOneBy(['name' => $consumableDiseaseConfigData['name']]);

            if ($consumableDiseaseConfig === null) {
                $consumableDiseaseConfig = new ConsumableDiseaseConfig();
            }

            $consumableDiseaseConfig
                ->setName($consumableDiseaseConfigData['name'])
                ->setCauseName($consumableDiseaseConfigData['causeName'])
                ->setDiseasesChances($consumableDiseaseConfigData['diseasesChances'])
                ->setDiseasesDelayMin($consumableDiseaseConfigData['diseasesDelayMin'])
                ->setDiseasesDelayLength($consumableDiseaseConfigData['diseasesDelayLength'])
                ->setEffectNumber($consumableDiseaseConfigData['effectNumber'])
                ->setHealthyFood($consumableDiseaseConfigData['healthyFood']);

            if ($consumableDiseaseConfigData['diseaseCause'] !== null) {   /** @var ?DiseaseCauseConfig $cause */
                $cause = $this->diseaseCauseConfigRepository->findOneBy(['causeName' => $consumableDiseaseConfigData['diseaseCause']]);
                if ($cause === null) {
                    throw new \Exception("Disease cause config {$consumableDiseaseConfigData['diseaseCause']} set by {$consumableDiseaseConfig->getName()} do not exist.");
                }
                $consumableDiseaseConfig->setDiseasesName($cause->getDiseases()->toArray());
            }

            $this->entityManager->persist($consumableDiseaseConfig);
        }
        $this->entityManager->flush();
    }
}
