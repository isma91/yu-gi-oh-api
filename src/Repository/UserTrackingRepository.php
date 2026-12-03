<?php

namespace App\Repository;

use App\Entity\UserTracking;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<UserTracking>
 *
 * @method UserTracking|null find($id, $lockMode = null, $lockVersion = null)
 * @method UserTracking|null findOneBy(array $criteria, array $orderBy = null)
 * @method UserTracking[]    findAll()
 * @method UserTracking[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserTrackingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserTracking::class);
    }

    public function findLastFingerprint(Uuid $sessionUuid): ?string
    {
        $result = $this->createQueryBuilder("t")
            ->select("t.fingerprint")
            ->where("t.sessionUuid = :sessionUuid")
            ->setParameter("sessionUuid", $sessionUuid, "uuid")
            ->orderBy("t.id", "DESC")
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        return $result["fingerprint"] ?? NULL;
    }

    //    /**
    //     * @return UserTracking[] Returns an array of UserTracking objects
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

    //    public function findOneBySomeField($value): ?UserTracking
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
