<?php

declare(strict_types=1);

namespace Mush\Player\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Mush\Achievement\Enum\StatisticEnum;
use Mush\Achievement\ValueObject\StatisticGain;
use Mush\Daedalus\Entity\ClosedDaedalus;
use Mush\Daedalus\Entity\Daedalus;
use Mush\MetaGame\Entity\SanctionEvidenceInterface;
use Mush\Player\Enum\EndCauseEnum;
use Mush\Player\ValueObject\PlayerHighlight;
use Mush\Skill\Enum\SkillEnum;
use Mush\Triumph\Enum\TriumphEnum;
use Mush\Triumph\ValueObject\TriumphGain;
use Mush\User\Entity\User;
use Symfony\Component\Serializer\Annotation\Groups;

#[ApiResource(
    operations: [
        new GetCollection(
            security: 'is_granted("ROLE_USER")',
            filters: ['default.search_filter', 'default.order_filter', 'closedPlayer.order_filter', 'closedPlayer.search_filter'],
        ),
        new Get(
            security: 'is_granted("ROLE_USER") and is_granted("DAEDALUS_IS_FINISHED", object)',
        ),
    ],
    normalizationContext: ['groups' => ['closed_player_read']],
    paginationItemsPerPage: 25,
)]
#[ApiResource(
    uriTemplate: '/closed_daedaluses/{closedDaedalusId}/players',
    operations: [new GetCollection()],
    uriVariables: [
        'closedDaedalusId' => new Link(fromProperty: 'players', fromClass: ClosedDaedalus::class),
    ],
    normalizationContext: ['groups' => ['closed_player_read']],
    security: 'is_granted("ROLE_USER")',
)]
#[ORM\Entity]
class ClosedPlayer implements SanctionEvidenceInterface
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', length: 255, nullable: false)]
    #[Groups(['closed_player_read'])]
    private int $id;

    #[ORM\OneToOne(mappedBy: 'closedPlayer', targetEntity: PlayerInfo::class)]
    private PlayerInfo $playerInfo;

    #[ORM\ManyToOne(targetEntity: ClosedDaedalus::class, inversedBy: 'players')]
    #[Groups(['closed_player_read'])]
    private ClosedDaedalus $closedDaedalus;

    #[ORM\Column(type: 'string', length: 512, nullable: true)]
    #[Groups(['closed_player_read'])]
    private ?string $message = null;

    #[ORM\Column(type: 'string', nullable: false)]
    #[Groups(['closed_player_read'])]
    private string $endCause = EndCauseEnum::NO_INFIRMERIE;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['closed_player_read'])]
    private int $dayDeath = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['closed_player_read'])]
    private int $cycleDeath = 0;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $triumph = 0;

    #[ORM\Column(type: 'integer', nullable: false)]
    #[Groups(['closed_player_read'])]
    private int $likes = 0;

    #[ORM\Column(type: 'boolean', nullable: false)]
    #[Groups(['closed_player_read'])]
    private bool $isMush = false;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTime $finishedAt = null;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private bool $messageIsHidden = false;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private bool $messageIsEdited = false;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private bool $isAlphaMush = false;

    #[ORM\Column(type: 'array', nullable: false, options: ['default' => 'a:0:{}'])]
    private array $triumphGains = [];

    #[ORM\Column(type: 'array', nullable: false, options: ['default' => 'a:0:{}'])]
    private array $playerHighlights = [];

    #[ORM\Column(type: 'array', nullable: false, options: ['default' => 'a:0:{}'])]
    private array $statisticGains = [];

    #[ORM\Column(type: 'json', nullable: false, options: ['default' => '[]'])]
    private array $humanSkills = [];

    #[ORM\Column(type: 'json', nullable: false, options: ['default' => '[]'])]
    private array $mushSkills = [];

    public function getId(): int
    {
        return $this->id;
    }

    public function getPlayerInfo(): PlayerInfo
    {
        return $this->playerInfo;
    }

    public function isDaedalusFinished(): bool
    {
        return $this->getClosedDaedalus()->isDaedalusFinished();
    }

    public function setPlayerInfo(PlayerInfo $playerInfo): static
    {
        $this->playerInfo = $playerInfo;

        return $this;
    }

    public function getClosedDaedalus(): ClosedDaedalus
    {
        return $this->closedDaedalus;
    }

    public function setClosedDaedalus(ClosedDaedalus $closedDaedalus): self
    {
        $this->closedDaedalus = $closedDaedalus;

        return $this;
    }

    #[Groups(['closed_player_read'])]
    public function getLanguage(): string
    {
        return $this->getClosedDaedalus()->getLanguage();
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function getDayDeath(): int
    {
        return $this->dayDeath;
    }

    public function getCycleDeath(): int
    {
        return $this->cycleDeath;
    }

    public function setDayCycleDeath(Daedalus $daedalus): static
    {
        $this->dayDeath = $daedalus->getDay();
        $this->cycleDeath = $daedalus->getCycle();

        return $this;
    }

    public function getLikes(): int
    {
        return $this->likes;
    }

    public function addLike(): static
    {
        ++$this->likes;

        return $this;
    }

    public function getTriumph(): ?int
    {
        return $this->triumph;
    }

    public function setTriumph(int $quantity): static
    {
        $this->triumph = $quantity;

        return $this;
    }

    public function getEndCause(): string
    {
        return $this->endCause;
    }

    public function setEndCause(string $endCause): static
    {
        $this->endCause = $endCause;

        return $this;
    }

    public function setIsMush(bool $isMush): static
    {
        $this->isMush = $isMush;

        return $this;
    }

    public function isMush(): bool
    {
        return $this->isMush;
    }

    public function isHuman(): bool
    {
        return $this->isMush() === false;
    }

    // getter for API Platform serialization
    public function getIsMush(): bool
    {
        return $this->isMush;
    }

    public function getFinishedAt(): ?\DateTime
    {
        return $this->finishedAt;
    }

    public function setFinishedAt(\DateTime $finishedAt): static
    {
        $this->finishedAt = $finishedAt;

        return $this;
    }

    public function getFinishedAtOrThrow(): \DateTime
    {
        return $this->finishedAt ?? throw new \RuntimeException('This closed player does not have finished at set');
    }

    public function hideMessage(): static
    {
        $this->messageIsHidden = true;

        return $this;
    }

    public function messageIsHidden(): bool
    {
        return $this->messageIsHidden;
    }

    public function editMessage(string $newMessage): static
    {
        $this->setMessage($newMessage);
        $this->messageIsEdited = true;

        return $this;
    }

    public function messageIsEdited(): bool
    {
        return $this->messageIsEdited;
    }

    public function getLogName(): string
    {
        return $this->getPlayerInfo()->getCharacterConfig()->getCharacterName();
    }

    public function isAlive(): bool
    {
        return $this->playerInfo->isAlive();
    }

    #[Groups(['closed_player_read'])]
    public function getCharacterKey(): string
    {
        return $this->playerInfo->getCharacterConfig()->getCharacterName();
    }

    #[Groups(['closed_player_read'])]
    public function getUserId(): string
    {
        return $this->playerInfo->getUser()->getUserId();
    }

    #[Groups(['closed_player_read'])]
    public function getUsername(): string
    {
        return $this->playerInfo->getUser()->getUsername();
    }

    #[Groups(['closed_player_read'])]
    public function getClosedDaedalusId(): int
    {
        return $this->closedDaedalus->getId();
    }

    public function getUser(): User
    {
        return $this->playerInfo->getUser();
    }

    public function getClassName(): string
    {
        return static::class;
    }

    public function getCycle(): int
    {
        return $this->getCycleDeath();
    }

    public function getDay(): int
    {
        return $this->getDayDeath();
    }

    public function isAlphaMush(): bool
    {
        return $this->isAlphaMush;
    }

    public function flagAsAlphaMush(): static
    {
        $this->isAlphaMush = true;

        return $this;
    }

    public function getPlayerOrThrow(): Player
    {
        return $this->playerInfo->getPlayer() ?? throw new \RuntimeException('This closed player has no player');
    }

    public function isDead(): bool
    {
        return $this->playerInfo->isDead();
    }

    public function recordTriumphGain(TriumphEnum $triumphKey, int $quantity): void
    {
        foreach ($this->triumphGains as $key => $gainArray) {
            $gain = TriumphGain::fromArray($gainArray);
            if ($gain->equals($triumphKey, $quantity, $this->isMush())) {
                $gain->incrementCount();
                $this->triumphGains[$key] = $gain->toArray();

                return;
            }
        }

        $this->triumphGains[] = (new TriumphGain($triumphKey, $quantity, 1, $this->isMush()))->toArray();
    }

    public function recordSkill(SkillEnum $skill): static
    {
        if ($skill->isMushSkill()) {
            $this->mushSkills = $this->withSkill($this->mushSkills, $skill);
        } else {
            $this->humanSkills = $this->withSkill($this->humanSkills, $skill);
        }

        return $this;
    }

    /**
     * @return string[]
     */
    public function getHumanSkills(): array
    {
        return $this->humanSkills;
    }

    /**
     * @return string[]
     */
    public function getMushSkills(): array
    {
        return $this->mushSkills;
    }

    public function getTriumphGains(): ArrayCollection
    {
        return new ArrayCollection(
            array_map(static fn (array $gain) => TriumphGain::fromArray($gain), $this->triumphGains)
        );
    }

    /**
     * @return PlayerHighlight[]
     */
    public function getPlayerHighlights(): array
    {
        return array_map(static fn (array $highlight) => PlayerHighlight::fromArray($highlight), $this->playerHighlights);
    }

    public function addPlayerHighlight(PlayerHighlight $playerHighlight): static
    {
        if (\in_array($playerHighlight->toArray(), $this->playerHighlights, true)) {
            return $this;
        }

        // add at the begining of the array
        array_unshift($this->playerHighlights, $playerHighlight->toArray());

        return $this;
    }

    public function recordStatisticGain(StatisticEnum $statisticKey, int $count, int $existing = 0): void
    {
        foreach ($this->statisticGains as $key => $gainArray) {
            $gain = StatisticGain::fromArray($gainArray);
            if ($gain->getStatisticKey() === $statisticKey) {
                $gain->incrementCount($count);
                $this->statisticGains[$key] = $gain->toArray();

                return;
            }
        }

        $this->statisticGains[] = (new StatisticGain($statisticKey, $count, $existing))->toArray();
    }

    /**
     * @return StatisticGain[]
     */
    public function getStatisticGains(): array
    {
        return array_map(static fn (array $gain) => StatisticGain::fromArray($gain), $this->statisticGains);
    }

    public function getName(): string
    {
        return $this->playerInfo->getName();
    }

    #[Groups(['closed_player_read'])]
    public function getDaysSurvived(): int
    {
        return $this->dayDeath;
    }

    #[Groups(['closed_player_read'])]
    public function getCyclesSurvived(): int
    {
        return $this->cycleDeath;
    }

    /**
     * @param string[] $skills
     *
     * @return string[]
     */
    private function withSkill(array $skills, SkillEnum $skill): array
    {
        return \in_array($skill->value, $skills, true) ? $skills : [...$skills, $skill->value];
    }
}
