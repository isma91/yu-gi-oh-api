<?php

namespace App\Repository;

use App\Entity\Card;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<Card>
 *
 * @method Card|null find($id, $lockMode = null, $lockVersion = null)
 * @method Card|null findOneBy(array $criteria, array $orderBy = null)
 * @method Card[]    findAll()
 * @method Card[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Card::class);
    }

    /**
     * Random id in SQL, the derived table makes RAND() evaluated once
     */
    public function findRandom(): ?Card
    {
        $id = $this->getEntityManager()->getConnection()->fetchOne(
            "SELECT c.id FROM card c
            JOIN (SELECT FLOOR(1 + RAND() * MAX(id)) AS random_id FROM card) r ON c.id >= r.random_id
            WHERE c.removed_at IS NULL ORDER BY c.id LIMIT 1"
        );
        if ($id === FALSE) {
            return NULL;
        }
        return $this->createQueryBuilder("c")
            ->addSelect("t", "p")
            ->leftJoin("c.translations", "t")
            ->leftJoin("c.pictures", "p")
            ->where("c.id = :id")
            ->setParameter("id", (int)$id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Every relation serialized in card_info with 2 queries, the to-many relations are split
     * between them to keep the cartesian product small (prints can be more than 100 rows)
     */
    public function findInfoByUuid(string $uuid): ?Card
    {
        $card = $this->createQueryBuilder("c")
            ->addSelect("cat", "sub", "type", "attr", "t", "p", "s", "r")
            ->leftJoin("c.category", "cat")
            ->leftJoin("c.subCategory", "sub")
            ->leftJoin("c.type", "type")
            ->leftJoin("c.attribute", "attr")
            ->leftJoin("c.translations", "t")
            ->leftJoin("c.prints", "p")
            ->leftJoin("p.set", "s")
            ->leftJoin("p.rarity", "r")
            ->where("c.uuid = :uuid")
            ->setParameter("uuid", Uuid::fromString($uuid), "uuid")
            ->getQuery()
            ->getOneOrNullResult();
        if ($card === NULL) {
            return NULL;
        }
        $this->createQueryBuilder("c")
            ->addSelect("st", "a", "la", "f", "pic", "h")
            ->leftJoin("c.subTypes", "st")
            ->leftJoin("c.archetypes", "a")
            ->leftJoin("c.linkArrows", "la")
            ->leftJoin("c.formats", "f")
            ->leftJoin("c.pictures", "pic")
            ->leftJoin("c.textHistories", "h")
            ->where("c.id = :id")
            ->setParameter("id", $card->getId())
            ->getQuery()
            ->getResult();
        return $card;
    }

    //    /**
    //     * @return Card[] Returns an array of Card objects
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

    //    public function findOneBySomeField($value): ?Card
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
