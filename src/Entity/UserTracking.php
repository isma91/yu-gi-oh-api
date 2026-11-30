<?php

namespace App\Entity;

use App\Repository\UserTrackingRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Uid\Uuid;

/**
 * Written at login and refresh, only when the ip or the browser of the session changed
 */
#[ORM\Entity(repositoryClass: UserTrackingRepository::class)]
class UserTracking
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["user_admin_info"])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'userTrackings')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?User $user = null;

    #[ORM\Column(type: 'uuid')]
    #[Groups(["user_admin_info"])]
    private ?Uuid $sessionUuid = null;

    #[ORM\Column]
    #[Groups(["user_admin_info"])]
    private array $info = [];

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["user_admin_info"])]
    private ?string $route = null;

    #[ORM\Column(length: 64)]
    #[Groups(["user_admin_info"])]
    private ?string $fingerprint = null;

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

    public function getInfo(): array
    {
        return $this->info;
    }

    public function setInfo(array $info): static
    {
        $this->info = $info;

        return $this;
    }

    public function getRoute(): ?string
    {
        return $this->route;
    }

    public function setRoute(?string $route): static
    {
        $this->route = $route;

        return $this;
    }

    public function getFingerprint(): ?string
    {
        return $this->fingerprint;
    }

    public function setFingerprint(string $fingerprint): static
    {
        $this->fingerprint = $fingerprint;

        return $this;
    }

    #[Groups(["user_admin_info"])]
    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }
}
