<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserToken;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserToken>
 *
 * @method UserToken|null find($id, $lockMode = null, $lockVersion = null)
 * @method UserToken|null findOneBy(array $criteria, array $orderBy = null)
 * @method UserToken[]    findAll()
 * @method UserToken[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserToken::class);
    }

    /**
     * Token of a valid JWT with its user in one query, nothing when revoked, refreshed or user deleted
     */
    public function findActiveByJti(string $jti): ?UserToken
    {
        return $this->createQueryBuilder("t")
            ->addSelect("u")
            ->innerJoin("t.user", "u")
            ->where("t.jti = :jti")
            ->andWhere("t.accessExpiresAt > :now")
            ->andWhere("u.deletedAt IS NULL")
            ->setParameter("jti", $jti)
            ->setParameter("now", new DateTime())
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findValidByRefreshTokenHash(string $refreshTokenHash): ?UserToken
    {
        return $this->createQueryBuilder("t")
            ->addSelect("u")
            ->innerJoin("t.user", "u")
            ->where("t.refreshTokenHash = :hash")
            ->andWhere("t.refreshExpiresAt > :now")
            ->andWhere("u.deletedAt IS NULL")
            ->setParameter("hash", $refreshTokenHash)
            ->setParameter("now", new DateTime())
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function deleteByUser(User $user, ?UserToken $except = NULL): void
    {
        $qb = $this->createQueryBuilder("t")
            ->delete()
            ->where("t.user = :user")
            ->setParameter("user", $user);
        if ($except !== NULL) {
            $qb->andWhere("t.id != :except")->setParameter("except", $except->getId());
        }
        $qb->getQuery()->execute();
    }

    public function deleteExpired(): int
    {
        return $this->createQueryBuilder("t")
            ->delete()
            ->where("t.refreshExpiresAt <= :now")
            ->setParameter("now", new DateTime())
            ->getQuery()
            ->execute();
    }

//    /**
//     * @return UserToken[] Returns an array of UserToken objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('u')
//            ->andWhere('u.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('u.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?UserToken
//    {
//        return $this->createQueryBuilder('u')
//            ->andWhere('u.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
