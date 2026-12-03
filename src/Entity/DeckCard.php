<?php

namespace App\Entity;

use App\Repository\DeckCardRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: DeckCardRepository::class)]
#[ORM\UniqueConstraint(columns: ["deck_id", "card_id", "zone"])]
class DeckCard
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'deckCards')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?Deck $deck = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(["deck_info"])]
    private ?Card $card = null;

    /**
     * main-deck, extra-deck or side-deck
     */
    #[ORM\Column(length: 20)]
    #[Groups(["deck_info"])]
    private ?string $zone = null;

    #[ORM\Column]
    #[Groups(["deck_info"])]
    private int $quantity = 1;

    /**
     * Artwork chosen for this card, one of the card pictures
     */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: "SET NULL")]
    #[Groups(["deck_info"])]
    private ?CardPicture $picture = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDeck(): ?Deck
    {
        return $this->deck;
    }

    public function setDeck(?Deck $deck): static
    {
        $this->deck = $deck;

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

    public function getZone(): ?string
    {
        return $this->zone;
    }

    public function setZone(string $zone): static
    {
        $this->zone = $zone;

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

    public function getPicture(): ?CardPicture
    {
        return $this->picture;
    }

    public function setPicture(?CardPicture $picture): static
    {
        $this->picture = $picture;

        return $this;
    }
}
