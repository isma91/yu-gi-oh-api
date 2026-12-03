<?php

namespace App\Entity;

use App\Repository\FormatRepository;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use OpenApi\Attributes as OA;

#[OA\Schema(
    description: "A way to play the game where a Card can be legal: TCG, OCG, Master Duel, GOAT..."
)]
#[ORM\Entity(repositoryClass: FormatRepository::class)]
class Format
{
    use TimestampableEntity;

    #[OA\Property(description: "Internal unique identifier of the Format", type: "integer", nullable: false)]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["card_info", "format_list"])]
    private ?int $id = null;

    #[OA\Property(description: "Name of the Format", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255)]
    #[Groups(["card_info", "format_list"])]
    private ?string $name = null;

    #[OA\Property(description: "Slugify name of the Format", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255, unique: true)]
    #[Groups(["card_info", "format_list"])]
    private ?string $slugName = null;

    public function getId(): ?int
    {
        return $this->id;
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
}
