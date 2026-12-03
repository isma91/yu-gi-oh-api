<?php

namespace App\Entity;

use App\Repository\CardCollectionItemRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * The print can be unknown (new OCG card without english or french print yet), the user sets it later
 */
#[ORM\Entity(repositoryClass: CardCollectionItemRepository::class)]
class CardCollectionItem
{
    public const CONDITIONS = ["mint", "near-mint", "excellent", "good", "light-played", "played", "poor"];
    public const EDITIONS = ["1st-edition", "unlimited", "limited"];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["card_collection_info"])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?CardCollection $cardCollection = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(["card_collection_info"])]
    private ?Card $card = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: "SET NULL")]
    #[Groups(["card_collection_info"])]
    private ?CardPrint $print = null;

    #[ORM\Column]
    #[Groups(["card_collection_info"])]
    private int $quantity = 1;

    #[ORM\Column(name: "card_condition", length: 20, nullable: true)]
    #[Groups(["card_collection_info"])]
    private ?string $condition = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Groups(["card_collection_info"])]
    private ?string $edition = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCardCollection(): ?CardCollection
    {
        return $this->cardCollection;
    }

    public function setCardCollection(?CardCollection $cardCollection): static
    {
        $this->cardCollection = $cardCollection;

        return $this;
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

    public function getPrint(): ?CardPrint
    {
        return $this->print;
    }

    public function setPrint(?CardPrint $print): static
    {
        $this->print = $print;

        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getCondition(): ?string
    {
        return $this->condition;
    }

    public function setCondition(?string $condition): static
    {
        $this->condition = $condition;

        return $this;
    }

    public function getEdition(): ?string
    {
        return $this->edition;
    }

    public function setEdition(?string $edition): static
    {
        $this->edition = $edition;

        return $this;
    }
}
