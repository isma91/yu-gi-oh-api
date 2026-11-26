<?php

namespace App\Entity;

use App\Repository\CardRepository;
use DateTimeInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;
use OpenApi\Attributes as OA;

#[OA\Schema(
    description: "The Card Entity, all info is stored in this entity."
)]
#[ORM\Entity(repositoryClass: CardRepository::class)]
class Card
{
    use TimestampableEntity;

    #[OA\Property(description: "Internal unique identifier of the Card", type: "integer", nullable: false)]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["search_card", "card_info", "card_random_info"])]
    private ?int $id = null;

    #[OA\Property(description: "Public unique identifier of the Card", type: "string", nullable: false)]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups(["search_card", "card_info", "card_random_info"])]
    private ?Uuid $uuid = null;

    #[OA\Property(description: "Konami database identifier, the same for TCG and OCG", type: "integer", nullable: true)]
    #[ORM\Column(unique: true, nullable: true)]
    #[Groups(["card_info"])]
    private ?int $konamiId = null;

    #[OA\Property(description: "Main identifier on YGOPRODeck, can change over time", type: "integer", nullable: false)]
    #[ORM\Column(unique: true)]
    #[Groups(["card_info"])]
    private ?int $ygoprodeckId = null;

    #[OA\Property(description: "English name of the Card", type: "string", maxLength: 255, nullable: false)]
    #[ORM\Column(length: 255)]
    #[Groups(["search_card", "card_info", "card_random_info"])]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $slugName = null;

    #[OA\Property(description: "English text of the Card", type: "string", nullable: false)]
    #[ORM\Column(type: Types::TEXT)]
    #[Groups(["search_card", "card_info"])]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $slugDescription = null;

    #[OA\Property(description: "English pendulum effect of the Card", type: "string", nullable: true)]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?string $pendulumDescription = null;

    #[OA\Property(description: "French name of the Card", type: "string", maxLength: 255, nullable: true)]
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["search_card", "card_info", "card_random_info"])]
    private ?string $nameFr = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $slugNameFr = null;

    #[OA\Property(description: "French text of the Card", type: "string", nullable: true)]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?string $descriptionFr = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $slugDescriptionFr = null;

    #[OA\Property(description: "French pendulum effect of the Card", type: "string", nullable: true)]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?string $pendulumDescriptionFr = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(["search_card", "card_info"])]
    private ?Category $category = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?SubCategory $subCategory = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?Type $type = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?CardAttribute $attribute = null;

    #[ORM\ManyToMany(targetEntity: SubType::class, inversedBy: 'cards')]
    #[Groups(["search_card", "card_info"])]
    private Collection $subTypes;

    #[ORM\ManyToMany(targetEntity: Archetype::class)]
    #[Groups(["search_card", "card_info"])]
    private Collection $archetypes;

    #[ORM\ManyToMany(targetEntity: LinkArrow::class)]
    #[Groups(["search_card", "card_info"])]
    private Collection $linkArrows;

    #[OA\Property(description: "Level of the Monster", type: "integer", nullable: true)]
    #[ORM\Column(nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?int $level = null;

    #[OA\Property(description: "Rank of the Xyz Monster", type: "integer", nullable: true)]
    #[ORM\Column(name: "card_rank", nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?int $rank = null;

    #[OA\Property(description: "Link Rating of the Link Monster", type: "integer", nullable: true)]
    #[ORM\Column(nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?int $linkRating = null;

    #[OA\Property(description: "Pendulum Scale of the Pendulum Monster", type: "integer", nullable: true)]
    #[ORM\Column(nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?int $pendulumScale = null;

    #[OA\Property(description: "ATK of the Monster, null when unknown (?) or not a Monster", type: "integer", nullable: true)]
    #[ORM\Column(nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?int $atk = null;

    #[OA\Property(description: "True when the ATK is ?", type: "boolean", nullable: false)]
    #[ORM\Column(options: ["default" => false])]
    #[Groups(["search_card", "card_info"])]
    private bool $isAtkUnknown = false;

    #[OA\Property(description: "DEF of the Monster, null when unknown (?), Link Monster or not a Monster", type: "integer", nullable: true)]
    #[ORM\Column(nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?int $def = null;

    #[OA\Property(description: "True when the DEF is ?", type: "boolean", nullable: false)]
    #[ORM\Column(options: ["default" => false])]
    #[Groups(["search_card", "card_info"])]
    private bool $isDefUnknown = false;

    #[OA\Property(description: "If the Monster has an effect, null for Spell and Trap", type: "boolean", nullable: true)]
    #[ORM\Column(nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?bool $isEffect = null;

    #[ORM\Column(options: ["default" => false])]
    #[Groups(["search_card", "card_info"])]
    private bool $isPendulum = false;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?DateTimeInterface $tcgReleaseDate = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(["search_card", "card_info"])]
    private ?DateTimeInterface $ocgReleaseDate = null;

    #[ORM\OneToMany(mappedBy: 'card', targetEntity: CardFormat::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(["card_info"])]
    private Collection $cardFormats;

    #[ORM\OneToMany(mappedBy: 'card', targetEntity: CardPrint::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(["card_info"])]
    private Collection $prints;

    #[ORM\OneToMany(mappedBy: 'card', targetEntity: CardPicture::class, cascade: ['persist', 'remove'])]
    #[Groups(["search_card", "card_info", "card_random_info"])]
    private Collection $pictures;

    #[ORM\OneToMany(mappedBy: 'card', targetEntity: CardTextHistory::class, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(["replacedAt" => "DESC"])]
    #[Groups(["card_info"])]
    private Collection $textHistories;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $sourceHash = null;

    #[OA\Property(description: "Date when the Card disappeared from the source", type: "string", format: "date-time", nullable: true)]
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(["card_info"])]
    private ?DateTimeInterface $removedAt = null;

    public function __construct()
    {
        $this->uuid = Uuid::v7();
        $this->subTypes = new ArrayCollection();
        $this->archetypes = new ArrayCollection();
        $this->linkArrows = new ArrayCollection();
        $this->cardFormats = new ArrayCollection();
        $this->prints = new ArrayCollection();
        $this->pictures = new ArrayCollection();
        $this->textHistories = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUuid(): ?Uuid
    {
        return $this->uuid;
    }

    public function getKonamiId(): ?int
    {
        return $this->konamiId;
    }

    public function setKonamiId(?int $konamiId): static
    {
        $this->konamiId = $konamiId;

        return $this;
    }

    public function getYgoprodeckId(): ?int
    {
        return $this->ygoprodeckId;
    }

    public function setYgoprodeckId(int $ygoprodeckId): static
    {
        $this->ygoprodeckId = $ygoprodeckId;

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

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getSlugDescription(): ?string
    {
        return $this->slugDescription;
    }

    public function setSlugDescription(string $slugDescription): static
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

    public function getNameFr(): ?string
    {
        return $this->nameFr;
    }

    public function setNameFr(?string $nameFr): static
    {
        $this->nameFr = $nameFr;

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

    public function getDescriptionFr(): ?string
    {
        return $this->descriptionFr;
    }

    public function setDescriptionFr(?string $descriptionFr): static
    {
        $this->descriptionFr = $descriptionFr;

        return $this;
    }

    public function getSlugDescriptionFr(): ?string
    {
        return $this->slugDescriptionFr;
    }

    public function setSlugDescriptionFr(?string $slugDescriptionFr): static
    {
        $this->slugDescriptionFr = $slugDescriptionFr;

        return $this;
    }

    public function getPendulumDescriptionFr(): ?string
    {
        return $this->pendulumDescriptionFr;
    }

    public function setPendulumDescriptionFr(?string $pendulumDescriptionFr): static
    {
        $this->pendulumDescriptionFr = $pendulumDescriptionFr;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getSubCategory(): ?SubCategory
    {
        return $this->subCategory;
    }

    public function setSubCategory(?SubCategory $subCategory): static
    {
        $this->subCategory = $subCategory;

        return $this;
    }

    public function getType(): ?Type
    {
        return $this->type;
    }

    public function setType(?Type $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getAttribute(): ?CardAttribute
    {
        return $this->attribute;
    }

    public function setAttribute(?CardAttribute $attribute): static
    {
        $this->attribute = $attribute;

        return $this;
    }

    /**
     * @return Collection<int, SubType>
     */
    public function getSubTypes(): Collection
    {
        return $this->subTypes;
    }

    public function addSubType(SubType $subType): static
    {
        if (!$this->subTypes->contains($subType)) {
            $this->subTypes->add($subType);
        }

        return $this;
    }

    public function removeSubType(SubType $subType): static
    {
        $this->subTypes->removeElement($subType);

        return $this;
    }

    /**
     * @return Collection<int, Archetype>
     */
    public function getArchetypes(): Collection
    {
        return $this->archetypes;
    }

    public function addArchetype(Archetype $archetype): static
    {
        if (!$this->archetypes->contains($archetype)) {
            $this->archetypes->add($archetype);
        }

        return $this;
    }

    public function removeArchetype(Archetype $archetype): static
    {
        $this->archetypes->removeElement($archetype);

        return $this;
    }

    /**
     * @return Collection<int, LinkArrow>
     */
    public function getLinkArrows(): Collection
    {
        return $this->linkArrows;
    }

    public function addLinkArrow(LinkArrow $linkArrow): static
    {
        if (!$this->linkArrows->contains($linkArrow)) {
            $this->linkArrows->add($linkArrow);
        }

        return $this;
    }

    public function removeLinkArrow(LinkArrow $linkArrow): static
    {
        $this->linkArrows->removeElement($linkArrow);

        return $this;
    }

    public function getLevel(): ?int
    {
        return $this->level;
    }

    public function setLevel(?int $level): static
    {
        $this->level = $level;

        return $this;
    }

    public function getRank(): ?int
    {
        return $this->rank;
    }

    public function setRank(?int $rank): static
    {
        $this->rank = $rank;

        return $this;
    }

    public function getLinkRating(): ?int
    {
        return $this->linkRating;
    }

    public function setLinkRating(?int $linkRating): static
    {
        $this->linkRating = $linkRating;

        return $this;
    }

    public function getPendulumScale(): ?int
    {
        return $this->pendulumScale;
    }

    public function setPendulumScale(?int $pendulumScale): static
    {
        $this->pendulumScale = $pendulumScale;

        return $this;
    }

    public function getAtk(): ?int
    {
        return $this->atk;
    }

    public function setAtk(?int $atk): static
    {
        $this->atk = $atk;

        return $this;
    }

    public function isAtkUnknown(): bool
    {
        return $this->isAtkUnknown;
    }

    public function setIsAtkUnknown(bool $isAtkUnknown): static
    {
        $this->isAtkUnknown = $isAtkUnknown;

        return $this;
    }

    public function getDef(): ?int
    {
        return $this->def;
    }

    public function setDef(?int $def): static
    {
        $this->def = $def;

        return $this;
    }

    public function isDefUnknown(): bool
    {
        return $this->isDefUnknown;
    }

    public function setIsDefUnknown(bool $isDefUnknown): static
    {
        $this->isDefUnknown = $isDefUnknown;

        return $this;
    }

    public function isEffect(): ?bool
    {
        return $this->isEffect;
    }

    public function setIsEffect(?bool $isEffect): static
    {
        $this->isEffect = $isEffect;

        return $this;
    }

    public function isPendulum(): bool
    {
        return $this->isPendulum;
    }

    public function setIsPendulum(bool $isPendulum): static
    {
        $this->isPendulum = $isPendulum;

        return $this;
    }

    public function getTcgReleaseDate(): ?DateTimeInterface
    {
        return $this->tcgReleaseDate;
    }

    public function setTcgReleaseDate(?DateTimeInterface $tcgReleaseDate): static
    {
        $this->tcgReleaseDate = $tcgReleaseDate;

        return $this;
    }

    public function getOcgReleaseDate(): ?DateTimeInterface
    {
        return $this->ocgReleaseDate;
    }

    public function setOcgReleaseDate(?DateTimeInterface $ocgReleaseDate): static
    {
        $this->ocgReleaseDate = $ocgReleaseDate;

        return $this;
    }

    /**
     * @return Collection<int, CardFormat>
     */
    public function getCardFormats(): Collection
    {
        return $this->cardFormats;
    }

    public function addCardFormat(CardFormat $cardFormat): static
    {
        if (!$this->cardFormats->contains($cardFormat)) {
            $this->cardFormats->add($cardFormat);
            $cardFormat->setCard($this);
        }

        return $this;
    }

    public function removeCardFormat(CardFormat $cardFormat): static
    {
        $this->cardFormats->removeElement($cardFormat);

        return $this;
    }

    /**
     * @return Collection<int, CardPrint>
     */
    public function getPrints(): Collection
    {
        return $this->prints;
    }

    public function addPrint(CardPrint $print): static
    {
        if (!$this->prints->contains($print)) {
            $this->prints->add($print);
            $print->setCard($this);
        }

        return $this;
    }

    public function removePrint(CardPrint $print): static
    {
        $this->prints->removeElement($print);

        return $this;
    }

    /**
     * @return Collection<int, CardPicture>
     */
    public function getPictures(): Collection
    {
        return $this->pictures;
    }

    public function addPicture(CardPicture $picture): static
    {
        if (!$this->pictures->contains($picture)) {
            $this->pictures->add($picture);
            $picture->setCard($this);
        }

        return $this;
    }

    public function removePicture(CardPicture $picture): static
    {
        $this->pictures->removeElement($picture);

        return $this;
    }

    /**
     * @return Collection<int, CardTextHistory>
     */
    public function getTextHistories(): Collection
    {
        return $this->textHistories;
    }

    public function addTextHistory(CardTextHistory $textHistory): static
    {
        if (!$this->textHistories->contains($textHistory)) {
            $this->textHistories->add($textHistory);
            $textHistory->setCard($this);
        }

        return $this;
    }

    public function getSourceHash(): ?string
    {
        return $this->sourceHash;
    }

    public function setSourceHash(?string $sourceHash): static
    {
        $this->sourceHash = $sourceHash;

        return $this;
    }

    public function getRemovedAt(): ?DateTimeInterface
    {
        return $this->removedAt;
    }

    public function setRemovedAt(?DateTimeInterface $removedAt): static
    {
        $this->removedAt = $removedAt;

        return $this;
    }
}
