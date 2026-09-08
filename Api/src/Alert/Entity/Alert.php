<?php

declare(strict_types=1);

namespace Mush\Alert\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Mush\Alert\Entity\Collection\AlertElementCollection;
use Mush\Alert\Repository\AlertRepository;
use Mush\Daedalus\Entity\Daedalus;

#[ORM\Entity(repositoryClass: AlertRepository::class)]
#[ORM\Index(columns: ['daedalus_id', 'name'], name: 'alert_daedalus_id_name_idx')]
class Alert
{
    #[ORM\Version]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $version = 1;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', length: 255, nullable: false)]
    private ?int $id = null;

    #[ORM\Column(type: 'string')]
    private string $name;

    #[ORM\ManyToOne(targetEntity: Daedalus::class)]
    private Daedalus $daedalus;

    #[ORM\OneToMany(mappedBy: 'alert', targetEntity: AlertElement::class, cascade: ['ALL'])]
    private Collection $alertElements;

    public function __construct()
    {
        $this->alertElements = new AlertElementCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function setDaedalus(Daedalus $daedalus): self
    {
        $this->daedalus = $daedalus;

        return $this;
    }

    public function getDaedalus(): Daedalus
    {
        return $this->daedalus;
    }

    public function getAlertElements(): AlertElementCollection
    {
        if (!$this->alertElements instanceof AlertElementCollection) {
            $this->alertElements = new AlertElementCollection($this->alertElements->toArray());
        }

        return $this->alertElements;
    }

    public function addAlertElement(AlertElement $alertElement): self
    {
        $this->alertElements->add($alertElement);
        $alertElement->setAlert($this);

        return $this;
    }
}
