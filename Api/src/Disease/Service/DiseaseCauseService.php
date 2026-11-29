<?php

declare(strict_types=1);

namespace Mush\Disease\Service;

use Mush\Daedalus\Entity\Daedalus;
use Mush\Disease\Entity\Config\DiseaseCauseConfig;
use Mush\Disease\Entity\ConsumableDiseaseAttribute;
use Mush\Disease\Entity\PlayerDisease;
use Mush\Disease\Enum\DiseaseCauseEnum;
use Mush\Equipment\Entity\GameEquipment;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Game\Service\Random\D100RollServiceInterface;
use Mush\Game\Service\Random\ProbaCollectionRandomElementServiceInterface;
use Mush\Game\Service\RandomServiceInterface;
use Mush\Player\Entity\Player;
use Mush\RoomLog\Enum\LogEnum;
use Mush\RoomLog\Service\RoomLogServiceInterface;
use Mush\Status\Enum\EquipmentStatusEnum;

final readonly class DiseaseCauseService implements DiseaseCauseServiceInterface
{
    private const int HAZARDOUS_RATE = 50;
    private const int DECOMPOSING_RATE = 90;

    public function __construct(
        private ConsumableDiseaseServiceInterface $consumableDiseaseService,
        private D100RollServiceInterface $d100Roll,
        private ProbaCollectionRandomElementServiceInterface $probaCollectionRandomElement,
        private PlayerDiseaseServiceInterface $playerDiseaseService,
        private RandomServiceInterface $randomService,
        private RoomLogServiceInterface $roomLogService,
    ) {}

    public function handleSpoiledFood(Player $player, GameEquipment $gameEquipment): void
    {
        if ($this->foodShouldMakePlayerSick($gameEquipment)) {
            $this->handleDiseaseForCause(DiseaseCauseEnum::PERISHED_FOOD, $player);
        }
    }

    public function handleConsumable(Player $player, GameEquipment $gameEquipment): void
    {
        $consumableEffect = $this->consumableDiseaseService->findConsumableDiseases($gameEquipment->getName(), $player->getDaedalus());

        if ($consumableEffect !== null) {
            /** @var ConsumableDiseaseAttribute $disease */
            foreach ($consumableEffect->getDiseases() as $disease) {
                if ($this->d100Roll->isSuccessful($disease->getRate())) {
                    $this->playerDiseaseService->createDiseaseFromName(
                        $disease->getDisease(),
                        $player,
                        [DiseaseCauseEnum::CONSUMABLE_EFFECT],
                        $disease->getDelayMin(),
                        $disease->getDelayLength()
                    );
                }
            }

            /** @var ConsumableDiseaseAttribute $cure */
            foreach ($consumableEffect->getCures() as $cure) {
                $disease = $player->getMedicalConditionByName($cure->getDisease());
                if ($disease && $disease->isActive()) {
                    // make a log to inform the player
                    if ($disease->hasReceivedMedication() === false) {
                        $config = $disease->getDiseaseConfig();
                        $this->roomLogService->createLog(
                            LogEnum::DISEASE_TREATED_DRUG,
                            $player->getPlace(),
                            VisibilityEnum::PRIVATE,
                            'event_log',
                            $player,
                            [$config->getLogKey() => $config->getLogName()],
                            new \DateTime()
                        );
                    }

                    // set disease as medicated
                    $disease->setReceivedMedication(true);
                    $this->playerDiseaseService->persist($disease);
                }
            }
        }
    }

    public function findCauseConfigByDaedalus(string $causeName, Daedalus $daedalus): DiseaseCauseConfig
    {
        $causesConfigs = $daedalus->getGameConfig()->getDiseaseCauseConfig()->filter(static fn (DiseaseCauseConfig $causeConfig) => $causeConfig->getCauseName() === $causeName);

        if ($causesConfigs->count() !== 1) {
            throw new \Exception("there should be exactly 1 diseaseCauseConfig for this cause ({$causeName}).");
        }

        return $causesConfigs->first();
    }

    public function handleDiseaseForCause(string $cause, Player $player, int $delayMin = 0, int $delayLength = 0, \DateTime $time = new \DateTime()): PlayerDisease
    {
        $diseasesProbaCollection = $this->findCauseConfigByDaedalus($cause, $player->getDaedalus())->getDiseases();

        $diseaseName = (string) $this->probaCollectionRandomElement->generateFrom($diseasesProbaCollection);

        return $this->playerDiseaseService->createDiseaseFromName($diseaseName, $player, [$cause], $delayMin, $delayLength, $time);
    }

    public function giveAnyDisease(Player $player, int $delayMin = 0, int $delayLength = 0): PlayerDisease
    {
        $diseasesCollection = $player->getDaedalus()->getGameConfig()->getDiseaseConfig();

        $diseaseName = (string) $this->randomService->getRandomElement($diseasesCollection->toArray())->getDiseaseName();

        return $this->playerDiseaseService->createDiseaseFromName($diseaseName, $player, [], $delayMin, $delayLength);
    }

    public function foodShouldMakePlayerSick(GameEquipment $gameEquipment): bool
    {
        return $this->hazardousFoodShouldMakePlayerSick($gameEquipment) || $this->decomposingFoodShouldMakePlayerSick($gameEquipment);
    }

    public function hazardousFoodShouldMakePlayerSick(GameEquipment $gameEquipment): bool
    {
        return $gameEquipment->hasStatus(EquipmentStatusEnum::HAZARDOUS) && $this->d100Roll->isSuccessful(self::HAZARDOUS_RATE);
    }

    public function decomposingFoodShouldMakePlayerSick(GameEquipment $gameEquipment): bool
    {
        return $gameEquipment->hasStatus(EquipmentStatusEnum::DECOMPOSING) && $this->d100Roll->isSuccessful(self::DECOMPOSING_RATE);
    }
}
