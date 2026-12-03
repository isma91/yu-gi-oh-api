<?php

namespace App\Repository;

use App\Entity\CardPicture;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<CardPicture>
 *
 * @method CardPicture|null find($id, $lockMode = null, $lockVersion = null)
 * @method CardPicture|null findOneBy(array $criteria, array $orderBy = null)
 * @method CardPicture[]    findAll()
 * @method CardPicture[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CardPictureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardPicture::class);
    }

    /**
     * @param string[] $uuids
     * @return array<string, CardPicture> by uuid, unknown or malformed uuids are just missing
     */
    public function findByUuids(array $uuids): array
    {
        $binaries = [];
        foreach (array_unique($uuids) as $uuid) {
            if (is_string($uuid) === TRUE && Uuid::isValid($uuid) === TRUE) {
                $binaries[] = Uuid::fromString($uuid)->toBinary();
            }
        }
        if (empty($binaries) === TRUE) {
            return [];
        }
        $result = [];
        $entities = $this->createQueryBuilder("p")
            ->where("p.uuid IN (:uuids)")
            ->setParameter("uuids", $binaries, ArrayParameterType::BINARY)
            ->getQuery()
            ->getResult();
        foreach ($entities as $entity) {
            $result[$entity->getUuid()->toRfc4122()] = $entity;
        }
        return $result;
    }


    //    /**
    //     * @return CardPicture[] Returns an array of CardPicture objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?CardPicture
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
