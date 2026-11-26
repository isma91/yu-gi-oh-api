<?php

namespace App\Entity;

use App\Repository\CardFormatRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use OpenApi\Attributes as OA;

#[OA\Schema(
    description: "A Format where the Card is legal, with its ban status in this Format."
)]
#[ORM\Entity(repositoryClass: CardFormatRepository::class)]
#[ORM\UniqueConstraint(columns: ["card_id", "format_id"])]
class CardFormat
{
    public const BAN_STATUS_FORBIDDEN = "forbidden";
    public const BAN_STATUS_LIMITED = "limited";
    public const BAN_STATUS_SEMI_LIMITED = "semi-limited";

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'cardFormats')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?Card $card = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(["card_info"])]
    private ?Format $format = null;

    #[OA\Property(
        description: "Ban status in this Format, null when unlimited",
        type: "string",
        enum: [self::BAN_STATUS_FORBIDDEN, self::BAN_STATUS_LIMITED, self::BAN_STATUS_SEMI_LIMITED],
        nullable: true
    )]
    #[ORM\Column(length: 20, nullable: true)]
    #[Groups(["card_info"])]
    private ?string $banStatus = null;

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

    public function getFormat(): ?Format
    {
        return $this->format;
    }

    public function setFormat(Format $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function getBanStatus(): ?string
    {
        return $this->banStatus;
    }

    public function setBanStatus(?string $banStatus): static
    {
        $this->banStatus = $banStatus;

        return $this;
    }
}
