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

    #[OA\Property(description: "English name of the LinkArrow", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255)]
    #[Groups(["search_card", "card_info", "link_arrow_list"])]
    private ?string $nameEn = null;

    #[OA\Property(description: "French name of the LinkArrow", type: "string", maxLength: 255, nullable: true)]
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["search_card", "card_info", "link_arrow_list"])]
    private ?string $nameFr = null;

    #[OA\Property(description: "Slugify english name of the LinkArrow", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255, unique: true)]
    #[Groups(["search_card", "card_info", "link_arrow_list"])]
    private ?string $slugNameEn = null;

    #[OA\Property(description: "Slugify french name of the LinkArrow", type: "string", maxLength: 255, nullable: true)]
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["search_card", "card_info", "link_arrow_list"])]
    private ?string $slugNameFr = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNameEn(): ?string
    {
        return $this->nameEn;
    }

    public function setNameEn(string $nameEn): static
    {
        $this->nameEn = $nameEn;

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

    public function getSlugNameEn(): ?string
    {
        return $this->slugNameEn;
    }

    public function setSlugNameEn(string $slugNameEn): static
    {
        $this->slugNameEn = $slugNameEn;

        return $this;
    }

    public function getSlugNameFr(): ?string
    {
        return $this->slugNameFr;
    }

    public function setSlugNameFr(?string $slugNameFr): static
    {
        $this->slugNameFr = $slugNameFr;

        return $this;
    }
}
