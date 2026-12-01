<?php

namespace App\Repository;

use App\Entity\Set;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Set>
 *
 * @method Set|null find($id, $lockMode = null, $lockVersion = null)
 * @method Set|null findOneBy(array $criteria, array $orderBy = null)
 * @method Set[]    findAll()
 * @method Set[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Set::class);
    }

    /**
     * Set with its prints, their rarity and a summary of each card in one query
     */
    public function findInfo(int $id): ?Set
    {
        return $this->createQueryBuilder("s")
            ->addSelect("p", "r", "c", "t", "pic")
            ->leftJoin("s.prints", "p")
            ->leftJoin("p.rarity", "r")
            ->leftJoin("p.card", "c")
            ->leftJoin("c.translations", "t")
            ->leftJoin("c.pictures", "pic")
            ->where("s.id = :id")
            ->setParameter("id", $id)
            ->orderBy("p.language", "ASC")
            ->addOrderBy("p.code", "ASC")
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return array{sets: Set[], total: int}
     */
    public function search(array $filter, array $sorts, int $page, int $limit): array
    {
        $qb = $this->createQueryBuilder("s");
        if (empty($filter["text"]) === FALSE) {
            $qb->andWhere("s.slugName LIKE :text OR s.code LIKE :code")
                ->setParameter("text", "%" . $filter["text"] . "%")
                ->setParameter("code", "%" . $filter["code"] . "%");
        }
        foreach (["releaseDate", "nbCard"] as $field) {
            foreach (["Min" => ">=", "Max" => "<="] as $suffix => $operator) {
                if (isset($filter[$field . $suffix]) === TRUE) {
                    $qb->andWhere(sprintf("s.%s %s :%s%s", $field, $operator, $field, $suffix))->setParameter($field . $suffix, $filter[$field . $suffix]);
                }
            }
        }
        $total = (int)(clone $qb)->select("COUNT(s.id)")->getQuery()->getSingleScalarResult();
        foreach ($sorts ?: [["field" => "releaseDate", "direction" => "DESC"]] as $index => ["field" => $field, "direction" => $direction]) {
            $column = $field === "name" ? "s.slugName" : "s." . $field;
            $qb->addSelect(sprintf("CASE WHEN %s IS NULL THEN 1 ELSE 0 END AS HIDDEN empty%d", $column, $index))
                ->addOrderBy("empty" . $index, "ASC")
                ->addOrderBy($column, $direction);
        }
        $sets = $qb->addOrderBy("s.id", "ASC")
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        return ["sets" => $sets, "total" => $total];
    }

    /**
     * Light list for the search form, a Set entity per row would be too heavy for 1000+ sets
     */
    public function findAllForFilter(): array
    {
        $sets = $this->createQueryBuilder("s")
            ->select("s.id", "s.name", "s.code", "s.releaseDate")
            ->orderBy("s.slugName", "ASC")
            ->getQuery()
            ->getArrayResult();
        return array_map(fn(array $set) => [...$set, "releaseDate" => $set["releaseDate"]?->format(DATE_ATOM)], $sets);
    }

    //    /**
    //     * @return Set[] Returns an array of Set objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('s.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Set
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
