<?php

namespace App\Entity;

use App\Repository\RarityRepository;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use OpenApi\Attributes as OA;

#[OA\Schema(
    description: "Rarity of a Print."
)]
#[ORM\Entity(repositoryClass: RarityRepository::class)]
class Rarity
{
    use TimestampableEntity;

    #[OA\Property(description: "Internal unique identifier of the Rarity", type: "integer", nullable: false)]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["card_info", "set_info", "search_card", "rarity_list"])]
    private ?int $id = null;

    #[OA\Property(description: "Name of the Rarity", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255)]
    #[Groups(["card_info", "set_info", "search_card", "rarity_list"])]
    private ?string $name = null;

    #[OA\Property(description: "Slugify name of the Rarity", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255, unique: true)]
    #[Groups(["card_info", "set_info", "search_card", "rarity_list"])]
    private ?string $slugName = null;

    #[OA\Property(description: "Short code of the Rarity, like (UR)", type: "string", maxLength: 20, nullable: true)]
    #[ORM\Column(length: 20, nullable: true)]
    #[Groups(["card_info", "set_info", "search_card", "rarity_list"])]
    private ?string $code = null;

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

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): static
    {
        $this->code = $code;

        return $this;
    }
}
