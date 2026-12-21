<?php

declare(strict_types=1);

namespace Mush\Disease\Service;

use Doctrine\ORM\EntityManagerInterface;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Disease\Entity\Config\ConsumableDiseaseConfig;
use Mush\Disease\Entity\Config\DiseaseConfig;
use Mush\Disease\Entity\ConsumableDisease;
use Mush\Disease\Entity\ConsumableDiseaseAttribute;
use Mush\Disease\Enum\MedicalConditionTypeEnum;
use Mush\Disease\Repository\ConsumableDiseaseRepository;
use Mush\Equipment\Enum\GameDrugEnum;
use Mush\Game\Entity\Collection\ProbaCollection;
use Mush\Game\Service\Random\GetRandomIntegerServiceInterface;
use Mush\Game\Service\RandomServiceInterface;
use Symfony\Contracts\Service\Attribute\Required;

class ConsumableDiseaseService implements ConsumableDiseaseServiceInterface
{
    public const int HEALTHY_STATUS_DURATION_MIN = 2;
    public const int HEALTHY_STATUS_DURATION_MAX = 4;
    private ConsumableDiseaseRepository $consumableDiseaseRepository;
    private EntityManagerInterface $entityManager;
    private RandomServiceInterface $randomService;
    private GetRandomIntegerServiceInterface $getRandomIntegerService;

    public function __construct(
        ConsumableDiseaseRepository $consumableDiseaseRepository,
        EntityManagerInterface $entityManager,
        RandomServiceInterface $randomService,
    ) {
        $this->consumableDiseaseRepository = $consumableDiseaseRepository;
        $this->entityManager = $entityManager;
        $this->randomService = $randomService;
    }

    #[Required]
    public function setGetRandomIntegerService(GetRandomIntegerServiceInterface $getRandomIntegerService): void
    {
        $this->getRandomIntegerService = $getRandomIntegerService;
    }

    public function removeAllConsumableDisease(Daedalus $daedalus): void
    {
        $consumableEffects = $this->consumableDiseaseRepository->findBy(['daedalus' => $daedalus]);
        foreach ($consumableEffects as $effect) {
            $this->entityManager->remove($effect);
            $this->entityManager->flush();
        }
    }

    public function findConsumableDiseases(string $name, Daedalus $daedalus): ?ConsumableDisease
    {
        $consumableDisease = $this->consumableDiseaseRepository->findOneBy(
            ['name' => $name, 'daedalus' => $daedalus]
        );

        $consumableDisease = $consumableDisease instanceof ConsumableDisease ? $consumableDisease : null;

        if ($consumableDisease === null) {
            $consumableDisease = $this->createConsumableDiseases($name, $daedalus);
        }

        return $consumableDisease;
    }

    public function generateCureEffectsForMedication(Daedalus $daedalus): void
    {
        $pillsConsumableDiseases = $this->getConsumableDiseasesForMedication($daedalus); // get all consumable diseases for pills
        shuffle($pillsConsumableDiseases); // put then in a random order
        $pillNumber = \count($pillsConsumableDiseases); // get the number of them

        $diseasesConfig = $daedalus->getGameConfig()->getDiseaseConfig()->filter(static fn (DiseaseConfig $config) => $config->isPhysicalDisease()); // get all diseases. Might need adjustement if we want to filter some of them.

        // then we go through all diseases to give them each a different pill. We go back to the first pill if we run out of them but still need to assign diseases
        $i = 0;
        foreach ($diseasesConfig as $disease) {
            $attribute = $this->createCureForDisease($disease->getDiseaseName());
            $attribute->setConsumableDisease($pillsConsumableDiseases[$i]);

            $this->entityManager->persist($attribute);

            $i = $i + 1 < $pillNumber ? $i + 1 : 0;
        }

        foreach ($pillsConsumableDiseases as $pill) {
            $this->entityManager->persist($pill);
        }

        $this->entityManager->flush();
    }

    public function createConsumableDiseases(string $name, Daedalus $daedalus): ?ConsumableDisease
    {
        $consumableDiseaseConfig = $this->findConsumableDiseaseConfigByNameAndDaedalus($name, $daedalus);

        if ($consumableDiseaseConfig === null) {
            return null;
        }

        $consumableDisease = new ConsumableDisease();
        $consumableDisease
            ->setDaedalus($daedalus)
            ->setName($name);
        $this->entityManager->persist($consumableDisease);

        // for now extra effect only work for diseases.
        $diseaseAmount = 0;
        if (\count($consumableDiseaseConfig->getEffectNumber()) > 0) {
            $diseaseAmount = (int) $this->randomService->getSingleRandomElementFromProbaCollection(
                $consumableDiseaseConfig->getEffectNumber()
            );
        }
        $diseasesNumberPossible = \count($consumableDiseaseConfig->getDiseasesName());

        // handle the creation of diseases effect if possible
        if ($diseaseAmount > 0 && $diseasesNumberPossible > 0) {
            $this->createDiseaseEffectFromConfigForConsumableDisease($consumableDisease, $consumableDiseaseConfig, $diseaseAmount);
        }
        // handle the healthy food effect
        $healthyFoodChance = $consumableDiseaseConfig->getHealthyFood();
        if ($healthyFoodChance > 0 && $this->getRandomIntegerService->execute(1, 100) <= $healthyFoodChance) {
            $consumableDisease->setHealthyDuration($this->randomService->random(
                self::HEALTHY_STATUS_DURATION_MIN,
                self::HEALTHY_STATUS_DURATION_MAX
            ));
        }

        /** @var ConsumableDiseaseAttribute $disease */
        foreach ($consumableDiseaseConfig->getAttributes() as $disease) {
            $ConsumableDiseaseAttribute = new ConsumableDiseaseAttribute();
            $ConsumableDiseaseAttribute
                ->setConsumableDisease($consumableDisease)
                ->setDisease($disease->getDisease())
                ->setRate($disease->getRate())
                ->setDelayMin($disease->getDelayMin())
                ->setDelayLength($disease->getDelayLength());

            $this->entityManager->persist($ConsumableDiseaseAttribute);
        }

        $this->entityManager->flush();

        return $consumableDisease;
    }

    /**
     * @return ConsumableDisease[]
     */
    public function getConsumableDiseasesForMedication(Daedalus $daedalus): array
    {
        $consumableDiseases = [];
        foreach (GameDrugEnum::getAll() as $drugName) {
            $drugConsumableDisease = $this->findConsumableDiseases($drugName, $daedalus);
            if (!$drugConsumableDisease) {
                continue;
            }
            $consumableDiseases[] = $drugConsumableDisease;
        }

        return $consumableDiseases;
    }

    private function findConsumableDiseaseConfigByNameAndDaedalus(string $name, Daedalus $daedalus): ?ConsumableDiseaseConfig
    {
        $consumableDiseaseConfigs = $daedalus->getGameConfig()
            ->getConsumableDiseaseConfig()->filter(static fn (ConsumableDiseaseConfig $consumableDiseaseConfig) => $consumableDiseaseConfig->getCauseName() === $name);

        if ($consumableDiseaseConfigs->count() === 0) {
            return null;
        }

        return $consumableDiseaseConfigs->first();
    }

    private function createDiseaseEffectFromConfigForConsumableDisease(
        ConsumableDisease $consumableDisease,
        ConsumableDiseaseConfig $consumableDiseaseConfig,
        int $number
    ): ConsumableDisease {
        $diseasesNames = $consumableDiseaseConfig->getDiseasesName();
        $selectedDiseases = $this->randomService->getRandomElementsFromProbaCollection(new ProbaCollection($diseasesNames), $number);

        foreach ($selectedDiseases as $name) {
            $diseaseCharacteristic = $this->createMedicalCharacteristic($name, $consumableDiseaseConfig, MedicalConditionTypeEnum::DISEASE);
            $diseaseCharacteristic->setConsumableDisease($consumableDisease);
            $this->entityManager->persist($diseaseCharacteristic);
        }

        return $consumableDisease;
    }

    private function createMedicalCharacteristic(string $diseaseName, ConsumableDiseaseConfig $config, string $type): ConsumableDiseaseAttribute
    {
        $ConsumableDiseaseAttribute = new ConsumableDiseaseAttribute();

        $rates = $config->getDiseasesChances();

        $ConsumableDiseaseAttribute
            ->setDisease($diseaseName)
            ->setType($type)
            ->setRate(
                $type === MedicalConditionTypeEnum::DISEASE
                ? (int) $this->randomService->getSingleRandomElementFromProbaCollection($rates)
                : 100
            );

        if ($type === MedicalConditionTypeEnum::DISEASE) {
            $delay = (int) $this->randomService->getSingleRandomElementFromProbaCollection($config->getDiseasesDelayMin());

            if ($delay > 0) {
                $ConsumableDiseaseAttribute
                    ->setDelayMin($delay)
                    ->setDelayLength((int) $this->randomService->getSingleRandomElementFromProbaCollection($config->getDiseasesDelayLength()));
            }
        }

        return $ConsumableDiseaseAttribute;
    }

    private function createCureForDisease(string $diseaseName): ConsumableDiseaseAttribute
    {
        $ConsumableDiseaseAttribute = new ConsumableDiseaseAttribute();

        $ConsumableDiseaseAttribute
            ->setDisease($diseaseName)
            ->setType(MedicalConditionTypeEnum::CURE)
            ->setRate(100);

        return $ConsumableDiseaseAttribute;
    }
}
