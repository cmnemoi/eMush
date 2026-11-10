<?php

declare(strict_types=1);

namespace Mush\Chat\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Mush\Chat\Enum\NeronMessageEnum;
use Mush\Daedalus\Entity\Neron;
use Mush\Game\Entity\TimestampableCancelInterface;
use Mush\MetaGame\Entity\SanctionEvidenceInterface;
use Mush\Player\Entity\Player;
use Mush\Player\Entity\PlayerInfo;
use Symfony\Component\Serializer\Annotation\Groups;

#[ApiResource(
    paginationEnabled: false,
    normalizationContext: ['groups' => ['message_read', 'moderation_read']],
    denormalizationContext: ['groups' => ['message_write']],
    operations: [
        new GetCollection(
            security: 'is_granted("ROLE_MODERATOR")',
            filters: ['message.search_filter', 'date.order_filter', 'default.date_filter', 'message.exists_filter'],
        ),
        new Get(
            security: 'is_granted("ROLE_MODERATOR")',
        ),
    ],
)]
#[ORM\Entity]
#[ORM\Index(columns: ['channel_id', 'updated_at'], name: 'message_channel_id_updated_at_idx')]
class Message implements TimestampableCancelInterface, SanctionEvidenceInterface
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', length: 255, nullable: false)]
    #[Groups(['message_read', 'moderation_read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: PlayerInfo::class)]
    private ?PlayerInfo $author = null;

    #[ORM\ManyToOne(targetEntity: PlayerInfo::class)]
    private ?PlayerInfo $pirateAuthor = null;

    #[ORM\ManyToOne(targetEntity: Neron::class)]
    private ?Neron $neron = null;

    #[ORM\OneToMany(mappedBy: 'parent', targetEntity: self::class, orphanRemoval: true, fetch: 'EAGER', cascade: ['all'])]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $child;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'child')]
    private ?Message $parent = null;

    #[ORM\ManyToOne(targetEntity: Channel::class, inversedBy: 'messages')]
    private Channel $channel;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $message;

    #[ORM\Column(type: 'array', nullable: true)]
    private array $translationParameters = [];

    #[ORM\ManyToMany(targetEntity: Player::class, fetch: 'EXTRA_LAZY')]
    #[ORM\JoinTable(name: 'message_readers')]
    private Collection $readers;

    #[ORM\ManyToMany(targetEntity: Player::class, inversedBy: 'favoriteMessages', fetch: 'EXTRA_LAZY')]
    #[ORM\JoinTable(name: 'message_favorites')]
    private Collection $favorites;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private bool $timestampableCanceled = false;

    #[ORM\Column(type: 'integer', nullable: false, options: ['default' => 0])]
    private int $day = 0;

    #[ORM\Column(type: 'integer', nullable: false, options: ['default' => 0])]
    private int $cycle = 0;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private bool $moderation = false;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private bool $ghost = false;

    public function __construct()
    {
        $this->child = new ArrayCollection();
        $this->readers = new ArrayCollection();
        $this->favorites = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuthor(): ?PlayerInfo
    {
        return $this->author;
    }

    public function setAuthor(?PlayerInfo $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getPirateAuthor(): ?PlayerInfo
    {
        return $this->pirateAuthor;
    }

    public function setPirateAuthor(?PlayerInfo $PirateAuthor): static
    {
        $this->pirateAuthor = $PirateAuthor;

        return $this;
    }

    public function getAuthorAsPlayerOrThrow(): Player
    {
        $author = $this->getAuthor()?->getPlayer();

        return $author instanceof Player ? $author : throw new \RuntimeException('Message does not have an author');
    }

    public function getNeron(): ?Neron
    {
        return $this->neron;
    }

    public function setNeron(?Neron $neron): self
    {
        $this->neron = $neron;

        return $this;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): static
    {
        $this->parent = $parent;

        if ($parent !== null) {
            $parent->addChild($this);
            $this->setChannel($parent->getChannel());
        }

        return $this;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function isNotInMushChannel(): bool
    {
        return $this->channel->isMushChannel() === false;
    }

    public function getTranslationParameters(): array
    {
        return $this->translationParameters;
    }

    public function setTranslationParameters(array $translationParameters): static
    {
        $this->translationParameters = $translationParameters;

        return $this;
    }

    public function getChannel(): Channel
    {
        return $this->channel;
    }

    public function setChannel(Channel $channel): static
    {
        $this->channel = $channel;

        return $this;
    }

    public function isInMushChannel(): bool
    {
        return $this->channel->isMushChannel();
    }

    public function getChild(): Collection
    {
        return $this->child;
    }

    public function setChild(Collection $child): static
    {
        $this->child = $child;

        return $this;
    }

    public function addChild(self $child): static
    {
        if ($this->child->contains($child)) {
            return $this;
        }

        $this->child->add($child);

        return $this;
    }

    public function addReader(Player $reader): static
    {
        if (!$this->readers->contains($reader)) {
            $this->readers->add($reader);
        }

        return $this;
    }

    public function isUnreadBy(Player $player): bool
    {
        return !$this->readers->contains($player);
    }

    public function isReadBy(Player $player): bool
    {
        return $this->readers->contains($player);
    }

    public function addFavorite(Player $player): static
    {
        if (!$this->favorites->contains($player)) {
            $this->favorites->add($player);
        }

        return $this;
    }

    public function removeFavorite(Player $player): static
    {
        $this->favorites->removeElement($player);

        return $this;
    }

    public function isFavoriteFor(Player $player): bool
    {
        return $this->favorites->contains($player);
    }

    public function isRoot(): bool
    {
        return $this->parent === null;
    }

    public function isTimestampableCanceled(): bool
    {
        return $this->timestampableCanceled;
    }

    public function cancelTimestampable(): static
    {
        $this->timestampableCanceled = true;

        return $this;
    }

    public function getClassName(): string
    {
        return static::class;
    }

    public function getDay(): int
    {
        return $this->day;
    }

    public function setDay(int $day): static
    {
        $this->day = $day;

        return $this;
    }

    public function getCycle(): int
    {
        return $this->cycle;
    }

    public function setCycle(int $cycle): static
    {
        $this->cycle = $cycle;

        return $this;
    }

    public function getCreatedAtOrThrow(): \DateTime
    {
        $createdAt = $this->getCreatedAt();
        if (!$createdAt) {
            throw new \RuntimeException('Message should have a createdAt date');
        }

        return $createdAt;
    }

    public function isNeronMessage(): bool
    {
        return $this->getNeron() !== null || $this->getMessage() === NeronMessageEnum::COMMAND_REFUSED;
    }

    public function isSystemMessage(): bool
    {
        return $this->author === null && $this->neron === null;
    }

    public function isAModerationMessage(): bool
    {
        return $this->moderation;
    }

    public function setAsModerationMessage(bool $moderation): self
    {
        $this->moderation = $moderation;

        return $this;
    }

    public function isAGhostMessage(): bool
    {
        return $this->ghost;
    }

    public function setAsGhostMessage(bool $ghost): self
    {
        $this->ghost = $ghost;

        return $this;
    }
}
