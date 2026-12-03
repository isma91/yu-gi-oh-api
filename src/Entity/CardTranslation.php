<?php

namespace App\Entity;

use App\Repository\CardTranslationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use OpenApi\Attributes as OA;

#[OA\Schema(
    description: "Name and texts of a Card in one language."
)]
#[ORM\Entity(repositoryClass: CardTranslationRepository::class)]
#[ORM\UniqueConstraint(columns: ["card_id", "language"])]
class CardTranslation
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'translations')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?Card $card = null;

    #[OA\Property(description: "ISO 639-1 code of the language", type: "string", maxLength: 2, nullable: false)]
    #[ORM\Column(length: 2)]
    #[Groups(["search_card", "card_info", "card_random_info"])]
    private ?string $language = null;

    #[ORM\Column(length: 20)]
    private ?string $source = null;

    #[OA\Property(description: "Name of the Card", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255)]
    #[Groups(["search_card", "card_info", "card_random_info"])]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $slugName = null;

    #[OA\Property(description: "Text of the Card, monster effect for a Pendulum", type: "string", nullable: true)]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $slugDescription = null;

    #[OA\Property(description: "Pendulum effect of the Card", type: "string", nullable: true)]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?string $pendulumDescription = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $slugPendulumDescription = null;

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

    public function getSlugName(): ?string
    {
        return $this->slugName;
    }

    public function setSlugName(string $slugName): static
    {
        $this->slugName = $slugName;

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

    public function getSlugDescription(): ?string
    {
        return $this->slugDescription;
    }

    public function setSlugDescription(?string $slugDescription): static
    {
        $this->slugDescription = $slugDescription;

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

    public function getSlugPendulumDescription(): ?string
    {
        return $this->slugPendulumDescription;
    }

    public function setSlugPendulumDescription(?string $slugPendulumDescription): static
    {
        $this->slugPendulumDescription = $slugPendulumDescription;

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
