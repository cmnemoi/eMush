<?php

declare(strict_types=1);

namespace Mush\Project\Normalizer;

use Mush\Action\Enum\ActionHolderEnum;
use Mush\Action\Normalizer\ActionHolderNormalizerTrait;
use Mush\Game\Service\TranslationServiceInterface;
use Mush\Player\Entity\Player;
use Mush\Project\Entity\Project;
use Mush\Project\Service\GetPlayerEfficiencyForProjectService;
use Mush\Skill\Enum\SkillEnum;
use Mush\Triumph\Service\ChangeTriumphFromEventService;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final class ProjectNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    use ActionHolderNormalizerTrait;
    use NormalizerAwareTrait;

    public function __construct(
        private readonly ChangeTriumphFromEventService $triumphFromEventService,
        private readonly GetPlayerEfficiencyForProjectService $getPlayerEfficiencyForProjectService,
        private readonly TranslationServiceInterface $translationService
    ) {}

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof Project;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            Project::class => true,
        ];
    }

    public function normalize($object, ?string $format = null, array $context = []): array
    {
        /** @var Project $project */
        $project = $object;

        if (\array_key_exists('normalizing_daedalus', $context)) {
            return $this->getNormalizedProjectForDaedalusContext($project);
        }

        return $this->getNormalizedProjectForTerminalContext($project, $format, $context);
    }

    private function getNormalizedProjectForDaedalusContext(Project $project): array
    {
        $language = $project->getDaedalus()->getLanguage();

        return [
            'type' => $project->getType()->toString(),
            'translatedType' => $this->translationService->translate(
                key: "{$project->getName()}.type",
                parameters: [],
                domain: 'project',
                language: $language
            ),
            'key' => $project->getName(),
            'name' => $this->translationService->translate(
                key: "{$project->getName()}.name",
                parameters: [],
                domain: 'project',
                language: $language
            ),
            'description' => $this->getDescriptionForProject($project, $language),
            'lore' => $this->translationService->translate(
                key: "{$project->getName()}.lore",
                parameters: [],
                domain: 'project',
                language: $language
            ),
        ];
    }

    private function getNormalizedProjectForTerminalContext(Project $project, ?string $format, array $context): array
    {
        $context[$project->getClassName()] = $project;

        /** @var Player $currentPlayer */
        $currentPlayer = $context['currentPlayer'];
        $language = $project->getDaedalus()->getLanguage();
        $playerEfficiency = $this->getPlayerEfficiencyForProjectService->execute($project, $currentPlayer);

        return [
            'id' => $project->getId(),
            'key' => $project->getName(),
            'name' => $this->translationService->translate(
                key: "{$project->getName()}.name",
                parameters: [],
                domain: 'project',
                language: $language
            ),
            'description' => $this->getDescriptionForProject($project, $language),
            'lore' => $this->translationService->translate(
                key: "{$project->getName()}.lore",
                parameters: [],
                domain: 'project',
                language: $language
            ),
            'progress' => "{$project->getProgress()}%",
            'efficiency' => $this->translationService->translate(
                key: 'efficiency',
                parameters: [
                    'min_efficiency' => $playerEfficiency->min,
                    'max_efficiency' => $playerEfficiency->max,
                ],
                domain: 'project',
                language: $language
            ),
            'efficiencyTooltipHeader' => $this->translationService->translate(
                key: 'efficiency.tooltip.header',
                parameters: [],
                domain: 'project',
                language: $language
            ),
            'efficiencyTooltipText' => $this->translationService->translate(
                key: 'efficiency.tooltip.text',
                parameters: [],
                domain: 'project',
                language: $language
            ),
            'bonusSkills' => $this->getTranslatedSkills($project->getBonusSkills(), $language),
            'isLastAdvancedProject' => $project->isLastProjectAdvanced(),
            'actions' => $this->getNormalizedActions($project, ActionHolderEnum::PROJECT, $currentPlayer, $format, $context),
        ];
    }

    private function getTranslatedSkills(array $skills, string $language): array
    {
        return array_map(
            fn (SkillEnum $skill) => [
                'key' => $skill->toString(),
                'name' => $this->translationService->translate(
                    key: "{$skill->toString()}.name",
                    parameters: ['character_gender' => 'other'],
                    domain: 'skill',
                    language: $language
                ),
                'description' => $this->translationService->translate(
                    key: "{$skill->toString()}.description",
                    parameters: ['character_gender' => 'other'],
                    domain: 'skill',
                    language: $language
                ),
            ],
            $skills
        );
    }

    private function getDescriptionForProject(Project $project, string $language): string
    {
        $translatedProjectDescription = $this->translationService->translate(
            key: "{$project->getName()}.description",
            parameters: [],
            domain: 'project',
            language: $language
        );
        if ($translatedProjectDescription === "{$project->getName()}.description") {
            $translatedProjectDescription = '';
        }
        $triumphQuantity = $this->triumphFromEventService->getProjectFinishedTriumph($project->getName(), $project->getDaedalus()->getDaedalusInfo()->getClosedDaedalus());
        $translatedTriumphGain = $triumphQuantity !== 0 ? $this->translationService->translate(
            key: 'project_grants_triumph',
            parameters: ['quantity' => $triumphQuantity],
            domain: 'misc',
            language: $language
        ) : '';

        return implode('//', array_filter([$translatedProjectDescription, $translatedTriumphGain]));
    }
}
