<?php

namespace App\Entity;

use App\Repository\DatabaseYGORepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: DatabaseYGORepository::class)]
class DatabaseYGO
{
    use TimestampableEntity;
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $databaseVersion = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $lastUpdate = null;

    #[ORM\Column(nullable: true)]
    private ?int $ygoresourcesRevision = null;

    /**
     * YGOPRODeck version read page by page, the pass is complete when every page is done
     */
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $syncingVersion = null;

    #[ORM\Column(options: ["default" => 0])]
    private int $syncOffset = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDatabaseVersion(): ?string
    {
        return $this->databaseVersion;
    }

    public function setDatabaseVersion(?string $databaseVersion): static
    {
        $this->databaseVersion = $databaseVersion;

        return $this;
    }

    public function getLastUpdate(): ?\DateTimeInterface
    {
        return $this->lastUpdate;
    }

    public function setLastUpdate(?\DateTimeInterface $lastUpdate): static
    {
        $this->lastUpdate = $lastUpdate;

        return $this;
    }

    public function getYgoresourcesRevision(): ?int
    {
        return $this->ygoresourcesRevision;
    }

    public function setYgoresourcesRevision(?int $ygoresourcesRevision): static
    {
        $this->ygoresourcesRevision = $ygoresourcesRevision;

        return $this;
    }

    public function getSyncingVersion(): ?string
    {
        return $this->syncingVersion;
    }

    public function setSyncingVersion(?string $syncingVersion): static
    {
        $this->syncingVersion = $syncingVersion;

        return $this;
    }

    public function getSyncOffset(): int
    {
        return $this->syncOffset;
    }

    public function setSyncOffset(int $syncOffset): static
    {
        $this->syncOffset = $syncOffset;

        return $this;
    }
}
