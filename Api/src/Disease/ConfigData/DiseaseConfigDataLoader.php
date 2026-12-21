<?php

declare(strict_types=1);

namespace Mush\Disease\ConfigData;

use Doctrine\ORM\EntityManagerInterface;
use Mush\Disease\Entity\Config\DiseaseConfig;
use Mush\Disease\Repository\DiseaseConfigRepository;
use Mush\Game\ConfigData\ConfigDataLoader;

class DiseaseConfigDataLoader extends ConfigDataLoader
{
    private DiseaseConfigRepository $diseaseConfigRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        DiseaseConfigRepository $diseaseConfigRepository,
    ) {
        parent::__construct($entityManager);
        $this->entityManager = $entityManager;
        $this->diseaseConfigRepository = $diseaseConfigRepository;
    }

    public function loadConfigsData(): void
    {
        foreach (DiseaseConfigData::getAll() as $diseaseConfigDto) {
            $diseaseConfig = $this->diseaseConfigRepository->findOneBy(['name' => $diseaseConfigDto->key]);

            if ($diseaseConfig instanceof DiseaseConfig) {
                $diseaseConfig->updateFromDto($diseaseConfigDto);
            } else {
                $diseaseConfig = DiseaseConfig::fromDto($diseaseConfigDto);
            }

            $this->entityManager->persist($diseaseConfig);
        }
        $this->entityManager->flush();
    }
}
