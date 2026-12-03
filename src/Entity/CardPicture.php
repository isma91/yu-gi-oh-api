<?php

namespace App\Entity;

use App\Repository\CardPictureRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;
use OpenApi\Attributes as OA;

#[OA\Schema(
    description: "A Card can have many CardPicture."
)]
#[ORM\Entity(repositoryClass: CardPictureRepository::class)]
class CardPicture
{
    private const CARD_PICTURE_ROUTE_BASE = "card-picture";
    private const UUID_NAMESPACE = "8aeaeed7-7cb0-43ce-a980-91688d3a2bf0";
    use TimestampableEntity;

    #[OA\Property(description: "Internal unique identifier of the CardPicture", type: "integer", nullable: false)]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["search_card", "card_info"])]
    private ?int $id = null;

    /**
     * Derived from idYGO so a picture always gets the same folder, even after the cards are reimported
     */
    #[OA\Property(description: "Public unique identifier of the CardPicture, also its storage folder", type: "string", nullable: false)]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups(["search_card", "card_info", "deck_list", "card_collection_list"])]
    private ?Uuid $uuid = null;

    #[OA\Property(description: "file name of the classic picture", type: "string", nullable: true)]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $picture = null;

    #[OA\Property(description: "file name of the picture cropped", type: "string", nullable: true)]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $pictureSmall = null;

    #[OA\Property(description: "file name of the artwork only", type: "string", nullable: true)]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $artwork = null;

    #[ORM\ManyToOne(inversedBy: 'pictures')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Card $card = null;

    #[OA\Property(description: "Unique identifier from remote api", type: "integer", nullable: false)]
    #[ORM\Column(unique: true)]
    private ?int $idYGO = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUuid(): ?Uuid
    {
        return $this->uuid;
    }

    private function _getUrl(?string $fileName): ?string
    {
        if ($fileName === NULL || $this->uuid === NULL) {
            return NULL;
        }
        return sprintf("/%s/display/%s/%s", self::CARD_PICTURE_ROUTE_BASE, $this->uuid->toRfc4122(), $fileName);
    }

    #[OA\Property(description: "get url for the classic picture", type: "string", nullable: true)]
    #[Groups(["card_info", "card_random_info", "search_card"])]
    public function getPictureUrl(): ?string
    {
        return $this->_getUrl($this->picture);
    }

    public function getPicture(): ?string
    {
        return $this->picture;
    }

    public function setPicture(?string $picture): static
    {
        $this->picture = $picture;

        return $this;
    }

    #[OA\Property(description: "get url for the small picture", type: "string", nullable: true)]
    #[Groups(["search_card", "card_info"])]
    public function getPictureSmallUrl(): ?string
    {
        return $this->_getUrl($this->pictureSmall);
    }

    public function getPictureSmall(): ?string
    {
        return $this->pictureSmall;
    }

    public function setPictureSmall(?string $pictureSmall): static
    {
        $this->pictureSmall = $pictureSmall;

        return $this;
    }

    #[OA\Property(description: "get url for the artwork", type: "string", nullable: true)]
    #[Groups(["card_info", "search_card", "deck_list", "card_collection_list"])]
    public function getArtworkUrl(): ?string
    {
        return $this->_getUrl($this->artwork);
    }

    public function getArtwork(): ?string
    {
        return $this->artwork;
    }

    public function setArtwork(?string $artwork): static
    {
        $this->artwork = $artwork;

        return $this;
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

    public function getIdYGO(): ?int
    {
        return $this->idYGO;
    }

    public function setIdYGO(int $idYGO): static
    {
        $this->idYGO = $idYGO;
        $this->uuid = Uuid::v5(Uuid::fromString(self::UUID_NAMESPACE), (string)$idYGO);

        return $this;
    }
}
