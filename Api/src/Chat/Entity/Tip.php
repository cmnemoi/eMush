<?php

declare(strict_types=1);

namespace Mush\Chat\Entity;

use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Mush\Player\Entity\Player;

#[ORM\Entity]
class Tip
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', length: 255, nullable: false)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Player::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Player $player;

    #[ORM\Column(type: 'string', nullable: false)]
    private string $translationKey;

    #[ORM\Column(type: 'string', nullable: false)]
    private string $type;

    public function __construct(Player $player, string $translationKey, string $type)
    {
        $this->player = $player;
        $this->translationKey = $translationKey;
        $this->type = $type;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPlayer(): Player
    {
        return $this->player;
    }

    public function getTranslationKey(): string
    {
        return $this->translationKey;
    }

    public function getType(): string
    {
        return $this->type;
    }
}
