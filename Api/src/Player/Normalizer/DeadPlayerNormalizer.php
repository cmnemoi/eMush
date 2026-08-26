<?php

declare(strict_types=1);

namespace Mush\Player\Normalizer;

use Mush\Achievement\Enum\StatisticStrategyEnum;
use Mush\Achievement\Repository\PendingStatisticRepositoryInterface;
use Mush\Achievement\Repository\StatisticRepositoryInterface;
use Mush\Achievement\ValueObject\StatisticGain;
use Mush\Daedalus\Entity\Daedalus;
use Mush\Game\Enum\GameStatusEnum;
use Mush\Game\Enum\LanguageEnum;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\Entity\ClosedPlayer;
use Mush\Player\Entity\Player;
use Mush\Player\Enum\EndCauseEnum;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class DeadPlayerNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    use NormalizerAwareTrait;

    private TranslationServiceInterface $translationService;
    private PendingStatisticRepositoryInterface $pendingStatisticRepository;
    private StatisticRepositoryInterface $statisticRepository;

    public function __construct(
        TranslationServiceInterface $translationService,
        PendingStatisticRepositoryInterface $pendingStatisticRepository,
        StatisticRepositoryInterface $statisticRepository,
    ) {
        $this->translationService = $translationService;
        $this->pendingStatisticRepository = $pendingStatisticRepository;
        $this->statisticRepository = $statisticRepository;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            Player::class => false,
        ];
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        $currentPlayer = $context['currentPlayer'] ?? null;

        return $data instanceof Player
            && $data === $currentPlayer
            && $data->getPlayerInfo()->getGameStatus() === GameStatusEnum::FINISHED;
    }

    public function normalize($object, ?string $format = null, array $context = []): array
    {
        /** @var Player $player */
        $player = $object;

        $daedalus = $player->getDaedalus();
        $language = $daedalus->getLanguage();
        $character = $player->getName();
        $playerInfo = $player->getPlayerInfo();
        $deadPlayerInfo = $playerInfo->getClosedPlayer();

        $endCause = $deadPlayerInfo->getEndCause();

        $context['language'] = $language;

        $playerData = [
            'id' => $player->getId(),
            'character' => [
                'key' => $character,
                'value' => $this->translationService->translate($character . '.name', [], 'characters', $language),
            ],
            'triumph' => [
                'name' => $this->translationService->translate('triumph.name', [], 'player', $language),
                'description' => $this->translationService->translate('triumph.description', [], 'player', $language),
                'quantity' => $player->getTriumph(),
            ],
            'daedalus' => [
                'key' => $daedalus->getId(),
                'calendar' => [
                    'name' => $this->translationService->translate('calendar.name', [], 'daedalus', $language),
                    'description' => $this->translationService->translate('calendar.description', [], 'daedalus', $language),
                    'cycle' => $daedalus->getCycle(),
                    'cycleName' => $this->translationService->translate(
                        key: 'cycle.name',
                        parameters: [],
                        domain: 'daedalus',
                        language: $language
                    ),
                    'day' => $daedalus->getDay(),
                    'dayName' => $this->translationService->translate(
                        key: 'day.name',
                        parameters: [],
                        domain: 'daedalus',
                        language: $language
                    ),
                ],
            ],
            'gameStatus' => $playerInfo->getGameStatus(),
            'endCause' => $this->normalizeEndReason($endCause, $language),
            'isMush' => $player->isMush(),
            'triumphGains' => $this->normalizer->normalize($deadPlayerInfo->getTriumphGains(), $format, $context),
            'playerHighlights' => $this->getNormalizedPlayerHighlights($player, $format, $context),
            'statisticGains' => $this->normalizer->normalize($this->getStatisticGains($player, $deadPlayerInfo, $daedalus), $format, $context),
        ];

        $playerData['players'] = $this->getOtherPlayers($player, $language);

        return $playerData;
    }

    /**
     * @return StatisticGain[]
     */
    private function getStatisticGains(Player $player, ClosedPlayer $deadPlayerInfo, Daedalus $daedalus): array
    {
        $statisticGains = $deadPlayerInfo->getStatisticGains();

        if ($daedalus->getDaedalusInfo()->isDaedalusFinished()) {
            return $statisticGains;
        }

        // Preview the stats directly from their still-pending statistics for ongoing ships.
        $pendingStatistics = $this->pendingStatisticRepository->findAllByClosedDaedalusIdAndUserId(
            $daedalus->getDaedalusInfo()->getClosedDaedalus()->getId(),
            $player->getUser()->getId()
        );

        foreach ($pendingStatistics as $pendingStatistic) {
            $config = $pendingStatistic->getConfig();
            $existingStatistic = $this->statisticRepository->findByNameAndUserIdOrNull($config->getName(), $player->getUser()->getId());

            // We ignore stats "gain" with MAX strategy that are inferior to the current value for the user.
            if ($config->getStrategy() === StatisticStrategyEnum::MAX
                && $existingStatistic !== null
                && $pendingStatistic->getCount() <= $existingStatistic->getCount()
            ) {
                continue;
            }

            $statisticGains[] = new StatisticGain($config->getName(), $pendingStatistic->getCount(), existing: $existingStatistic?->getCount() ?? 0);
        }

        return $statisticGains;
    }

    private function getOtherPlayers(Player $player, string $language): array
    {
        $otherPlayers = [];

        /** @var Player $otherPlayer */
        foreach ($player->getDaedalus()->getPlayers() as $otherPlayer) {
            if ($otherPlayer !== $player) {
                $character = $otherPlayer->getName();

                // TODO add likes
                $normalizedOtherPlayer = [
                    'id' => $otherPlayer->getId(),
                    'character' => [
                        'key' => $character,
                        'value' => $this->translationService->translate(
                            $character . '.name',
                            [],
                            'characters',
                            $language
                        ),
                        'description' => $this->translationService->translate(
                            $character . '.abstract',
                            [],
                            'characters',
                            $language
                        ),
                    ],
                ];

                $otherPlayerInfo = $otherPlayer->getPlayerInfo();
                $otherClosedPlayer = $otherPlayerInfo->getClosedPlayer();

                $normalizedOtherPlayer['deathDay'] = $otherClosedPlayer->getDayDeath();
                $normalizedOtherPlayer['deathCycle'] = $otherClosedPlayer->getCycleDeath();
                $normalizedOtherPlayer['likes'] = $otherClosedPlayer->getLikes();
                $normalizedOtherPlayer['isMush'] = $otherClosedPlayer->isMush();

                $endCause = $otherPlayerInfo->isAlive() ? EndCauseEnum::STILL_LIVING : $otherClosedPlayer->getEndCause();
                $normalizedOtherPlayer['endCause'] = $this->normalizeEndReason($endCause, $language);
                $otherPlayers[] = $normalizedOtherPlayer;
            }
        }

        return $otherPlayers;
    }

    private function normalizeEndReason(string $endCause, string $language): array
    {
        return [
            'key' => $endCause,
            'shortName' => $this->translationService->translate(
                $endCause . '.name',
                [],
                LanguageEnum::END_CAUSE,
                $language
            ),
            'name' => $this->translationService->translate(
                $endCause . '.short_name',
                [],
                LanguageEnum::END_CAUSE,
                $language
            ),
            'description' => $this->translationService->translate(
                $endCause . '.description',
                [],
                LanguageEnum::END_CAUSE,
                $language
            ),
        ];
    }

    private function getNormalizedPlayerHighlights(Player $player, ?string $format, array $context): array
    {
        $playerHighlights = $player->getPlayerInfo()->getPlayerHighlights();
        $normalizedPlayerHighlights = [];

        foreach ($playerHighlights as $playerHighlight) {
            $normalizedPlayerHighlight = $this->normalizer->normalize($playerHighlight, $format, $context);

            // Skip if the player highlight is already in the list (e.g. Upgrade drone which are different actions for each upgrade)
            if (\in_array($normalizedPlayerHighlight, $normalizedPlayerHighlights, true)) {
                continue;
            }

            // Skip if the player highlight has not been translated (e.g. failed actions)
            if ($normalizedPlayerHighlight === $playerHighlight->toTranslationKey()) {
                continue;
            }

            $normalizedPlayerHighlights[] = $normalizedPlayerHighlight;
        }

        return $normalizedPlayerHighlights;
    }
}
