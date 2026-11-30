<?php

namespace App\Entity;

use App\Repository\CategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use OpenApi\Attributes as OA;

#[OA\Schema(
    description: "The Major Category where the Card belong. A Card can have one Category."
)]
#[ORM\Entity(repositoryClass: CategoryRepository::class)]
class Category
{
    use TimestampableEntity;

    #[OA\Property(description: "Internal unique identifier of the Category", type: "integer", nullable: false)]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["search_card", "category_list", "card_info"])]
    private ?int $id = null;

    #[OA\Property(description: "English name of the Category", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255)]
    #[Groups(["search_card", "category_list", "card_info"])]
    private ?string $nameEn = null;

    #[OA\Property(description: "French name of the Category", type: "string", maxLength: 255, nullable: true)]
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["search_card", "category_list", "card_info"])]
    private ?string $nameFr = null;

    #[OA\Property(description: "Slugify english name of the Category", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255, unique: true)]
    #[Groups(["search_card", "category_list", "card_info"])]
    private ?string $slugNameEn = null;

    #[OA\Property(description: "Slugify french name of the Category", type: "string", maxLength: 255, nullable: true)]
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["search_card", "category_list", "card_info"])]
    private ?string $slugNameFr = null;

    #[OA\Property(description: "Array of SubCategory children")]
    #[ORM\ManyToMany(targetEntity: SubCategory::class)]
    #[Groups(["category_list"])]
    private Collection $subCategories;

    public function __construct()
    {
        $this->subCategories = new ArrayCollection();
    }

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

    /**
     * @return Collection<int, SubCategory>
     */
    public function getSubCategories(): Collection
    {
        return $this->subCategories;
    }

    public function addSubCategory(SubCategory $subCategory): static
    {
        if (!$this->subCategories->contains($subCategory)) {
            $this->subCategories->add($subCategory);
        }

        return $this;
    }

    public function removeSubCategory(SubCategory $subCategory): static
    {
        $this->subCategories->removeElement($subCategory);

        return $this;
    }
}
