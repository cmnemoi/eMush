<?php

declare(strict_types=1);

namespace Mush\Daedalus\Normalizer;

use Doctrine\Common\Collections\ArrayCollection;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Daedalus\Enum\DaedalusVariableEnum;
use Mush\Exploration\Entity\Exploration;
use Mush\Exploration\Service\PlanetServiceInterface;
use Mush\Game\Enum\GameStatusEnum;
use Mush\Game\Service\CycleServiceInterface;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\Entity\ClosedPlayer;
use Mush\Player\Entity\Player;
use Mush\Player\Repository\PlayerInfoRepositoryInterface;
use Mush\Project\Entity\Project;
use Mush\Project\Enum\ProjectName;
use Mush\Status\Enum\DaedalusStatusEnum;
use Mush\Status\Enum\PlayerStatusEnum;
use Mush\User\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class DaedalusNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    use NormalizerAwareTrait;

    private CycleServiceInterface $cycleService;
    private TranslationServiceInterface $translationService;
    private PlanetServiceInterface $planetService;

    public function __construct(
        CycleServiceInterface $cycleService,
        TranslationServiceInterface $translationService,
        PlanetServiceInterface $planetService,
        private readonly PlayerInfoRepositoryInterface $playerInfoRepository,
        private readonly TokenStorageInterface $tokenStorage,
    ) {
        $this->cycleService = $cycleService;
        $this->translationService = $translationService;
        $this->planetService = $planetService;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            Daedalus::class => false,
        ];
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        // This group is used to differentiate the normalizer for in-game Daedalus and Daedalus in the admin panel
        // Do not remove it
        $group = current($context['groups'] ?? []);

        return $data instanceof Daedalus && $group === false;
    }

    public function normalize($object, ?string $format = null, array $context = []): array
    {
        $context['normalizing_daedalus'] = true;

        /** @var Daedalus $daedalus */
        $daedalus = $object;

        $gameConfig = $daedalus->getGameConfig();
        $players = $daedalus->getPlayers();

        /** @var ArrayCollection<array-key, ClosedPlayer> $closedPlayers */
        $closedPlayers = $players->map(static fn (Player $player) => $player->getPlayerInfo()->getClosedPlayer());
        $playerCount = $daedalus->getPlayers()->count();

        $anonymush = $daedalus->getAlivePlayers()->getNumberOfAnonymushPlayers();
        $temporaryAnonymush = $daedalus->getAlivePlayers()->getNumberOfTemporaryAnonymushPlayers();
        $mushVisible = $daedalus->getAlivePlayers()->getMushPlayer()->count() - $anonymush - $temporaryAnonymush;

        if ($this->playerIsHuman()) {
            $anonymush = 0;
            $temporaryAnonymush = 0;
        }
        $totalMush = $anonymush + $temporaryAnonymush + $mushVisible;

        $humanDead = $closedPlayers->filter(static fn (ClosedPlayer $player) => $player->isDead() && $player->isHuman())->count();
        $mushDead = $closedPlayers->filter(static fn (ClosedPlayer $player) => $player->isDead() && $player->isMush())->count();
        $totalDeath = $humanDead + $mushDead;

        $cryoPlayers = $gameConfig->getDaedalusConfig()->getPlayerCount() - $playerCount;
        $humanAlive = $playerCount - $totalMush - $totalDeath;

        $language = $daedalus->getLanguage();

        $planet = $this->planetService->findPlanetInDaedalusOrbit($daedalus);
        if ($planet !== null) {
            $planet = $this->normalizer->normalize($planet, $format, $context);
        }

        $attackingHunters = $daedalus->getAttackingHunters()->count();

        return [
            'id' => $object->getId(),
            'game_config' => $object->getGameConfig()->getId(),
            'oxygen' => $this->normalizeDaedalusVariable($object, DaedalusVariableEnum::OXYGEN, $language),
            'fuel' => $this->normalizeDaedalusVariable($object, DaedalusVariableEnum::FUEL, $language),
            'hull' => $this->normalizeDaedalusVariable($object, DaedalusVariableEnum::HULL, $language),
            'shield' => $this->normalizeDaedalusVariable($object, DaedalusVariableEnum::SHIELD, $language),
            'timer' => [
                'name' => $this->translationService->translate('currentCycle.name', [], 'daedalus', $language),
                'description' => $this->translationService->translate(
                    'currentCycle.description',
                    [],
                    'daedalus',
                    $language
                ),
                'timerCycle' => $this->cycleService->getDateStartNextCycle($object)->format(\DateTimeInterface::ATOM),
            ],
            'calendar' => [
                'name' => $this->translationService->translate('calendar.name', [], 'daedalus', $language),
                'description' => $this->translationService->translate('calendar.description', [], 'daedalus', $language),
                'cycle' => $object->getCycle(),
                'cycleName' => $this->translationService->translate('cycle.name', [], 'daedalus', $language),
                'day' => $object->getDay(),
                'dayName' => $this->translationService->translate('day.name', [], 'daedalus', $language),
            ],
            'cryogenizedPlayers' => $cryoPlayers,
            'humanPlayerAlive' => $humanAlive,
            'humanPlayerDead' => $humanDead,
            'mushPlayerAlive' => $mushVisible,
            'mushPlayerDead' => $mushDead,
            'anonymushPlayer' => $anonymush,
            'temporaryAnonymush' => $temporaryAnonymush,
            'crewPlayer' => [
                'name' => $this->translationService->translate('crewPlayer.name', [], 'daedalus', $language),
                'description' => $this->translationService->translate(
                    'crewPlayer.description',
                    ['cryogenizedPlayers' => $cryoPlayers,
                        'playerAlive' => $daedalus->getPlayers()->getPlayerAlive()->count(),
                        'playerDead' => $daedalus->getPlayers()->getPlayerDead()->count(),
                        'mushAlive' => $mushVisible,
                        'mushDead' => $mushDead,
                        'anonymushPlayer' => $anonymush,
                        'temporaryAnonymush' => $temporaryAnonymush,
                    ],
                    'daedalus',
                    $language
                ), ],
            'inOrbitPlanet' => $planet,
            'isDaedalusTravelling' => $daedalus->hasStatus(DaedalusStatusEnum::TRAVELING),
            'attackingHunters' => $attackingHunters,
            'onGoingExploration' => $this->normalizeOnGoingExploration($daedalus),
            'projects' => $this->getNormalizedProjects($daedalus, $format, $context),
        ];
    }

    private function normalizeDaedalusVariable(Daedalus $daedalus, string $variable, string $language): ?array
    {
        $isVariableShield = $variable === DaedalusVariableEnum::SHIELD;
        $isPlasmaShieldDeactivated = $daedalus->isPlasmaShieldActive() === false;
        $plasmaShieldIsNotFinished = $daedalus->projectIsNotFinished(ProjectName::PLASMA_SHIELD);
        $hasSelectionBeenDone = $daedalus->getGameStatus() === GameStatusEnum::CURRENT;

        if ($isVariableShield && $plasmaShieldIsNotFinished) {
            return null;
        }

        $gameVariable = $daedalus->getVariableByName($variable);
        $maxValue = $gameVariable->getMaxValue();
        $quantity = $isVariableShield && $isPlasmaShieldDeactivated ? 0 : $gameVariable->getValue();

        $descriptionTranslationParameters = [];
        match ($variable) {
            DaedalusVariableEnum::SHIELD => $descriptionTranslationParameters['isPlasmaShieldDeactivated'] = $isPlasmaShieldDeactivated ? 'true' : 'false',
            DaedalusVariableEnum::OXYGEN => $descriptionTranslationParameters['hasSelectionBeenDone'] = $hasSelectionBeenDone ? 'true' : 'false',
            default => null
        };

        return [
            'quantity' => $quantity,
            'name' => $this->translationService->translate(
                $variable . '.name',
                [
                    'maximum' => $maxValue,
                    'quantity' => $quantity,
                ],
                'daedalus',
                $language
            ),
            'description' => $this->translationService->translate(
                $variable . '.description',
                $descriptionTranslationParameters,
                'daedalus',
                $language
            ),
        ];
    }

    private function getNormalizedProjects(Daedalus $daedalus, ?string $format, array $context): ?array
    {
        $normalizedProjects = [];
        if ($daedalus->getPilgred()->isFinished()) {
            $normalizedProjects['pilgred'] = $this->normalizer->normalize($daedalus->getPilgred(), format: $format, context: $context);
        }

        $normalizedProjects['neronProjects'] = $daedalus->getFinishedNeronProjects()->map(
            fn (Project $project) => $this->normalizer->normalize($project, $format, $context),
        )->toArray();

        $normalizedProjects['researchProjects'] = $daedalus->getFinishedResearchProjects()->map(
            fn (Project $project) => $this->normalizer->normalize($project, $format, $context),
        )->toArray();

        return $normalizedProjects;
    }

    private function normalizeOnGoingExploration(Daedalus $daedalus): ?array
    {
        $exploration = $daedalus->getExploration();
        if ($exploration === null) {
            return null;
        }

        $normalizedPlanet = $this->translationService->translate(
            'exploration_pop_up.planet',
            [
                'planetName' => $this->translationService->translate(
                    key: 'planet_name',
                    parameters: $exploration->getPlanet()->getName()->toArray(),
                    domain: 'planet',
                    language: $daedalus->getLanguage()
                ),
            ],
            'misc',
            $daedalus->getLanguage()
        );
        $normalizedExplorators = $this->translationService->translate(
            'exploration_pop_up.explorators',
            [
                'explorators' => $this->getTranslatedExploratorNames($exploration),
            ],
            'misc',
            $daedalus->getLanguage()
        );
        $normalizedEstimatedDuration = $this->translationService->translate(
            'exploration_pop_up.estimated_duration',
            [
                'estimatedDuration' => $exploration->getEstimatedDuration(),
            ],
            'misc',
            $daedalus->getLanguage()
        );

        return [
            'title' => $this->translationService->translate(
                'exploration_pop_up.title',
                [],
                'misc',
                $daedalus->getLanguage()
            ),
            'planet' => $normalizedPlanet,
            'explorators' => $normalizedExplorators,
            'estimatedDuration' => $normalizedEstimatedDuration,
        ];
    }

    private function getTranslatedExploratorNames(Exploration $exploration): string
    {
        /** @var array<int, string> $exploratorNames */
        $exploratorNames = $exploration->getAliveExplorators()
            ->filter(static fn (Player $player) => !$player->hasStatus(PlayerStatusEnum::LOST))
            ->map(fn (Player $player) => $this->translateExploratorName($player))
            ->toArray();

        return implode(', ', $exploratorNames);
    }

    private function translateExploratorName(Player $player): string
    {
        return $this->translationService->translate(
            key: $player->getLogName() . '.name',
            parameters: [],
            domain: 'characters',
            language: $player->getDaedalus()->getLanguage(),
        );
    }

    private function playerIsHuman(): bool
    {
        /** @var ?User $requestUser */
        // normalize for human if user not connected.
        $requestUser = $this->tokenStorage->getToken()?->getUser();
        if ($requestUser === null) {
            return true;
        }

        // normalize for human if user is not from daedalus
        $requestUserPlayerInfo = $this->playerInfoRepository->getCurrentPlayerInfoForUserOrNull($requestUser);
        $player = $requestUserPlayerInfo?->getPlayer();
        if ($player === null) {
            return true;
        }

        return $player->isHuman();
    }
}
