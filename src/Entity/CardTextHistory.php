<?php

namespace App\Entity;

use App\Repository\CardTextHistoryRepository;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use OpenApi\Attributes as OA;

#[OA\Schema(
    description: "A previous text of a Card (errata, unofficial OCG translation replaced by the TCG one...)."
)]
#[ORM\Entity(repositoryClass: CardTextHistoryRepository::class)]
class CardTextHistory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'textHistories')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?Card $card = null;

    #[OA\Property(description: "Language of the text (en, fr)", type: "string", maxLength: 2, nullable: false)]
    #[ORM\Column(length: 2)]
    #[Groups(["card_info"])]
    private ?string $language = null;

    #[ORM\Column(length: 255)]
    #[Groups(["card_info"])]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["card_info"])]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["card_info"])]
    private ?string $pendulumDescription = null;

    #[OA\Property(description: "Date when this text was replaced", type: "string", format: "date-time", nullable: false)]
    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(["card_info"])]
    private ?DateTimeInterface $replacedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCard(): ?Card
    {
        return $this->card;
    }

    public function setCard(?Card $card): static
    {
        $this->card = $card;

        return $this;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(string $language): static
    {
        $this->language = $language;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPendulumDescription(): ?string
    {
        return $this->pendulumDescription;
    }

    public function setPendulumDescription(?string $pendulumDescription): static
    {
        $this->pendulumDescription = $pendulumDescription;

        return $this;
    }

    public function getReplacedAt(): ?DateTimeInterface
    {
        return $this->replacedAt;
    }

    public function setReplacedAt(DateTimeInterface $replacedAt): static
    {
        $this->replacedAt = $replacedAt;

        return $this;
    }
}
