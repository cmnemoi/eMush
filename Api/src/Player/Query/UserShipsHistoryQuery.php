<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Mush\Player\Enum\EndCauseEnum;
use Mush\Player\Enum\ShipHighlightEnum;
use Mush\Player\Enum\SortDirectionEnum;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class UserShipsHistoryQuery
{
    public function __construct(
        public string $userId,
        public int $page,
        public int $itemsPerPage,
        public string $language,
        #[Assert\Valid]
        public ?NumberFilter $shipDays = null,
        #[Assert\Valid]
        public ?NumberFilter $playerDays = null,
        #[Assert\Choice(callback: [EndCauseEnum::class, 'getAll'])]
        public ?string $shipEndCause = null,
        #[Assert\Choice(callback: [EndCauseEnum::class, 'getAll'])]
        public ?string $playerEndCause = null,
        public ?bool $wasMush = null,
        #[Assert\Valid]
        public ?NumberFilter $triumph = null,
        /** @var HighlightCountFilter[] $highlightCounts */
        #[Assert\Valid]
        public array $highlightCounts = [],
        /** @var ShipHighlightEnum[] $achievedHighlights */
        #[Assert\All([new Assert\Choice(callback: [ShipHighlightEnum::class, 'getUncounted'])])]
        public array $achievedHighlights = [],
        /** @var ShipHighlightEnum[] $missedHighlights */
        #[Assert\All([new Assert\Choice(callback: [ShipHighlightEnum::class, 'getUncounted'])])]
        public array $missedHighlights = [],
        /** true for ships the viewer was also aboard, false for ships they were not. */
        public ?bool $sharedWithViewer = null,
        /** User browsing the history: overridden with the authenticated user, never trusted from the query string. */
        public ?string $viewerUserId = null,
        #[Assert\Choice(callback: [UserShipsHistoryOrderClause::class, 'getCriteria'])]
        public string $sortBy = UserShipsHistoryOrderClause::FINISHED_AT,
        public SortDirectionEnum $sortDirection = SortDirectionEnum::DESCENDING,
    ) {}

    /**
     * @psalm-suppress MoreSpecificReturnType, LessSpecificReturnStatement
     */
    public function withViewerUserId(?string $viewerUserId): self
    {
        return clone ($this, ['viewerUserId' => $viewerUserId]);
    }
}
