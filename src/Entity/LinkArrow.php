<?php

namespace App\Entity;

use App\Repository\LinkArrowRepository;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use OpenApi\Attributes as OA;

#[OA\Schema(
    description: "An arrow of a Link Monster. A Link Monster has as many arrows as its Link Rating."
)]
#[ORM\Entity(repositoryClass: LinkArrowRepository::class)]
class LinkArrow
{
    use TimestampableEntity;

    #[OA\Property(description: "Internal unique identifier of the LinkArrow", type: "integer", nullable: false)]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["search_card", "card_info", "link_arrow_list"])]
    private ?int $id = null;

    #[OA\Property(description: "Name of the LinkArrow", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255)]
    #[Groups(["search_card", "card_info", "link_arrow_list"])]
    private ?string $name = null;

    #[OA\Property(description: "French name of the LinkArrow", type: "string", maxLength: 255, nullable: true)]
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["search_card", "card_info", "link_arrow_list"])]
    private ?string $nameFr = null;

    #[OA\Property(description: "Slugify name of the LinkArrow", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255, unique: true)]
    #[Groups(["search_card", "card_info", "link_arrow_list"])]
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

    public function getNameFr(): ?string
    {
        return $this->nameFr;
    }

    public function setNameFr(?string $nameFr): static
    {
        $this->nameFr = $nameFr;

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
