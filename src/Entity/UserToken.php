<?php

namespace App\Entity;

use App\Repository\UserTokenRepository;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

/**
 * One access JWT and its one-shot refresh token, replaced by a new row on each refresh.
 * The JWT is valid only while its row exists, so deleting the row revokes it.
 */
#[ORM\Entity(repositoryClass: UserTokenRepository::class)]
class UserToken
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["user_admin_info", "user_token_info"])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'userTokens')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?User $user = null;

    /**
     * Same value for every token of a login, to follow a device across refreshes
     */
    #[ORM\Column(type: 'uuid')]
    #[Groups(["user_admin_info", "user_token_info"])]
    private ?Uuid $sessionUuid = null;

    #[ORM\Column(length: 64, unique: true)]
    private ?string $jti = null;

    #[ORM\Column(length: 64, unique: true)]
    private ?string $refreshTokenHash = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(["user_admin_info", "user_token_info"])]
    private ?DateTimeInterface $accessExpiresAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(["user_admin_info", "user_token_info"])]
    private ?DateTimeInterface $refreshExpiresAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getSessionUuid(): ?Uuid
    {
        return $this->sessionUuid;
    }

    public function setSessionUuid(Uuid $sessionUuid): static
    {
        $this->sessionUuid = $sessionUuid;

        return $this;
    }

    public function getJti(): ?string
    {
        return $this->jti;
    }

    public function setJti(string $jti): static
    {
        $this->jti = $jti;

        return $this;
    }

    public function getRefreshTokenHash(): ?string
    {
        return $this->refreshTokenHash;
    }

    public function setRefreshTokenHash(string $refreshTokenHash): static
    {
        $this->refreshTokenHash = $refreshTokenHash;

        return $this;
    }

    public function getAccessExpiresAt(): ?DateTimeInterface
    {
        return $this->accessExpiresAt;
    }

    public function setAccessExpiresAt(DateTimeInterface $accessExpiresAt): static
    {
        $this->accessExpiresAt = $accessExpiresAt;

        return $this;
    }

    public function getRefreshExpiresAt(): ?DateTimeInterface
    {
        return $this->refreshExpiresAt;
    }

    public function setRefreshExpiresAt(DateTimeInterface $refreshExpiresAt): static
    {
        $this->refreshExpiresAt = $refreshExpiresAt;

        return $this;
    }

    #[Groups(["user_admin_info", "user_token_info"])]
    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }
}
