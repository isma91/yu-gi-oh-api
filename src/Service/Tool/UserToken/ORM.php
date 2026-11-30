<?php

namespace App\Service\Tool\UserToken;

use App\Entity\User as UserEntity;
use App\Entity\UserToken as UserTokenEntity;
use App\Repository\UserTokenRepository;
use App\Repository\UserTrackingRepository;
use App\Service\Tool\Abstract\AbstractORM;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

class ORM extends AbstractORM
{
    public function __construct(
        EntityManagerInterface $em,
        UserTokenRepository $repository,
        private readonly UserTrackingRepository $userTrackingRepository
    )
    {
        parent::__construct($em, $repository);
    }

    public function findActiveByJti(string $jti): ?UserTokenEntity
    {
        return $this->repository->findActiveByJti($jti);
    }

    public function findValidByRefreshTokenHash(string $refreshTokenHash): ?UserTokenEntity
    {
        return $this->repository->findValidByRefreshTokenHash($refreshTokenHash);
    }

    /**
     * Deleted with a query to know if this request is the one which consumed it,
     * two requests with the same refresh token cannot both succeed
     */
    public function consume(UserTokenEntity $userToken): bool
    {
        $nbDeleted = $this->em->createQuery("DELETE FROM " . UserTokenEntity::class . " t WHERE t.id = :id")
            ->setParameter("id", $userToken->getId())
            ->execute();
        $this->em->detach($userToken);
        return $nbDeleted === 1;
    }

    public function deleteByUser(UserEntity $user, ?UserTokenEntity $except = NULL): void
    {
        $this->repository->deleteByUser($user, $except);
    }

    public function deleteExpired(): void
    {
        $this->repository->deleteExpired();
    }

    public function findLastFingerprint(Uuid $sessionUuid): ?string
    {
        return $this->userTrackingRepository->findLastFingerprint($sessionUuid);
    }
}
