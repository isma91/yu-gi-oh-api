<?php

namespace App\Entity;

use App\Repository\CardImportStateRepository;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;

/**
 * What the import knows about a Card: has it changed, was it seen in the current source version, what must be retried
 */
#[ORM\Entity(repositoryClass: CardImportStateRepository::class)]
class CardImportState
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: "CASCADE")]
    private ?Card $card = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $sourceHash = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $seenInVersion = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?DateTimeInterface $ygoresourcesSyncedAt = null;

    /**
     * Technical failures to retry on the next import (picture download, YGOResources call...)
     */
    #[ORM\Column(type: Types::JSON)]
    private array $failures = [];

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCard(): ?Card
    {
        return $this->card;
    }

    public function setCard(Card $card): static
    {
        $this->card = $card;

        return $this;
    }

    public function getSourceHash(): ?string
    {
        return $this->sourceHash;
    }

    public function setSourceHash(?string $sourceHash): static
    {
        $this->sourceHash = $sourceHash;

        return $this;
    }

    public function getSeenInVersion(): ?string
    {
        return $this->seenInVersion;
    }

    public function setSeenInVersion(?string $seenInVersion): static
    {
        $this->seenInVersion = $seenInVersion;

        return $this;
    }

    public function getYgoresourcesSyncedAt(): ?DateTimeInterface
    {
        return $this->ygoresourcesSyncedAt;
    }

    public function setYgoresourcesSyncedAt(?DateTimeInterface $ygoresourcesSyncedAt): static
    {
        $this->ygoresourcesSyncedAt = $ygoresourcesSyncedAt;

        return $this;
    }

    public function getFailures(): array
    {
        return $this->failures;
    }

    public function setFailures(array $failures): static
    {
        $this->failures = array_values($failures);

        return $this;
    }
}
