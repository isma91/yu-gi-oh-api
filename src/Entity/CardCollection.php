<?php

namespace App\Entity;

use App\Repository\CardCollectionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

/**
 * Physical cards owned by a user, by print (code, rarity, language) when it is known
 */
#[ORM\Entity(repositoryClass: CardCollectionRepository::class)]
class CardCollection
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups(["card_collection_info", "card_collection_list"])]
    private ?Uuid $uuid = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?User $user = null;

    #[ORM\Column(length: 255)]
    #[Groups(["card_collection_info", "card_collection_list"])]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $slugName = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["card_collection_info"])]
    private ?string $description = null;

    #[ORM\Column(options: ["default" => false])]
    #[Groups(["card_collection_info", "card_collection_list"])]
    private bool $isPublic = false;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: "SET NULL")]
    #[Groups(["card_collection_info", "card_collection_list"])]
    private ?CardPicture $picture = null;

    #[ORM\OneToMany(mappedBy: 'cardCollection', targetEntity: CardCollectionItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(["card_collection_info"])]
    private Collection $items;

    public function __construct()
    {
        $this->uuid = Uuid::v7();
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUuid(): ?Uuid
    {
        return $this->uuid;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
    }

    #[Groups(["card_collection_info", "card_collection_list"])]
    public function getUsername(): ?string
    {
        return $this->user?->getUsername();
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

    public function isPublic(): bool
    {
        return $this->isPublic;
    }

    public function setIsPublic(bool $isPublic): static
    {
        $this->isPublic = $isPublic;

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

    /**
     * @return Collection<int, CardCollectionItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(CardCollectionItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setCardCollection($this);
        }

        return $this;
    }

    public function removeItem(CardCollectionItem $item): static
    {
        $this->items->removeElement($item);

        return $this;
    }

    #[Groups(["card_collection_info", "card_collection_list"])]
    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }

    #[Groups(["card_collection_info", "card_collection_list"])]
    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updatedAt;
    }
}
