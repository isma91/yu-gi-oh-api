<?php

namespace App\Entity;

use App\Repository\CardPrintRepository;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use OpenApi\Attributes as OA;

#[OA\Schema(
    description: "A physical print of a Card: one code in one rarity. The same code can exist in several rarities."
)]
#[ORM\Entity(repositoryClass: CardPrintRepository::class)]
#[ORM\UniqueConstraint(columns: ["card_id", "code", "rarity_id", "language"])]
class CardPrint
{
    use TimestampableEntity;

    #[OA\Property(description: "Internal unique identifier of the Print", type: "integer", nullable: false)]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["card_info", "set_info", "card_collection_info"])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'prints')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    #[Groups(["set_info"])]
    private ?Card $card = null;

    #[ORM\ManyToOne(inversedBy: 'prints')]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(["card_info", "card_collection_info"])]
    private ?Set $set = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(["card_info", "set_info", "card_collection_info"])]
    private ?Rarity $rarity = null;

    #[OA\Property(description: "Full print code, like LOB-EN001", type: "string", maxLength: 50, nullable: false)]
    #[ORM\Column(length: 50)]
    #[Groups(["card_info", "set_info", "card_collection_info"])]
    private ?string $code = null;

    #[OA\Property(description: "Language of the Print (en, fr)", type: "string", maxLength: 2, nullable: false)]
    #[ORM\Column(length: 2)]
    #[Groups(["card_info", "set_info", "card_collection_info"])]
    private ?string $language = null;

    #[ORM\Column(length: 20)]
    private ?string $source = null;

    #[OA\Property(description: "Release date of the Print", type: "string", format: "date-time", nullable: true)]
    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(["card_info", "set_info", "card_collection_info"])]
    private ?DateTimeInterface $releaseDate = null;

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

    public function getSet(): ?Set
    {
        return $this->set;
    }

    public function setSet(?Set $set): static
    {
        $this->set = $set;

        return $this;
    }

    public function getRarity(): ?Rarity
    {
        return $this->rarity;
    }

    public function setRarity(?Rarity $rarity): static
    {
        $this->rarity = $rarity;

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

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

    public function getReleaseDate(): ?DateTimeInterface
    {
        return $this->releaseDate;
    }

    public function setReleaseDate(?DateTimeInterface $releaseDate): static
    {
        $this->releaseDate = $releaseDate;

        return $this;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function setSource(string $source): static
    {
        $this->source = $source;

        return $this;
    }
}
