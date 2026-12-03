<?php

namespace App\Repository;

use App\Entity\CardCollection;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use App\Entity\Card;
use App\Entity\User;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<CardCollection>
 *
 * @method CardCollection|null find($id, $lockMode = null, $lockVersion = null)
 * @method CardCollection|null findOneBy(array $criteria, array $orderBy = null)
 * @method CardCollection[]    findAll()
 * @method CardCollection[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CardCollectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardCollection::class);
    }

    /**
     * Everything serialized in the info route with 2 queries, the card collections are loaded apart
     */
    public function findInfo(string $uuid): ?CardCollection
    {
        $qb = $this->createQueryBuilder("cc")
            ->addSelect("u", "cover", "i", "c", "t", "pic", "cat", "sub", "type", "attr", "pr", "prs", "prr")
            ->innerJoin("cc.user", "u")
            ->leftJoin("cc.picture", "cover")
            ->leftJoin("cc.items", "i")
            ->leftJoin("i.card", "c")
            ->leftJoin("c.translations", "t")
            ->leftJoin("c.pictures", "pic")
            ->leftJoin("c.category", "cat")
            ->leftJoin("c.subCategory", "sub")
            ->leftJoin("c.type", "type")
            ->leftJoin("c.attribute", "attr");
        foreach ([["i.print", "pr"], ["pr.set", "prs"], ["pr.rarity", "prr"]] as [$relation, $joinAlias]) {
            $qb->leftJoin($relation, $joinAlias);
        }
        $found = $qb->where("cc.uuid = :uuid")
            ->setParameter("uuid", Uuid::fromString($uuid), "uuid")
            ->getQuery()
            ->getOneOrNullResult();
        if ($found === NULL) {
            return NULL;
        }
        $this->getEntityManager()->createQuery(
            "SELECT c, st, a, la FROM " . Card::class . " c LEFT JOIN c.subTypes st LEFT JOIN c.archetypes a LEFT JOIN c.linkArrows la
            WHERE c.id IN (SELECT IDENTITY(i.card) FROM " . CardCollection::class . " x JOIN x.items i WHERE x.id = :id)"
        )->setParameter("id", $found->getId())->getResult();
        return $found;
    }

    /**
     * @return array{items: CardCollection[], total: int}
     */
    public function searchByUser(User $user, ?string $text, array $sorts, int $page, int $limit): array
    {
        $qb = $this->createQueryBuilder("cc")
            ->addSelect("cover")
            ->leftJoin("cc.picture", "cover")
            ->where("cc.user = :user")
            ->setParameter("user", $user);
        if (empty($text) === FALSE) {
            $qb->andWhere("cc.slugName LIKE :text")->setParameter("text", "%" . $text . "%");
        }
        $total = (int)(clone $qb)->select("COUNT(cc.id)")->resetDQLPart("join")->getQuery()->getSingleScalarResult();
        foreach ($sorts ?: [["field" => "updatedAt", "direction" => "DESC"]] as ["field" => $field, "direction" => $direction]) {
            $qb->addOrderBy("cc." . ($field === "name" ? "slugName" : $field), $direction);
        }
        $items = $qb->addOrderBy("cc.id", "ASC")
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        return ["items" => $items, "total" => $total];
    }

    /**
     * @param int[] $ids
     * @return array<int, int> number of cards by id
     */
    public function countCards(array $ids): array
    {
        if (empty($ids) === TRUE) {
            return [];
        }
        $rows = $this->createQueryBuilder("cc")
            ->select("cc.id", "SUM(i.quantity) AS nbCard")
            ->innerJoin("cc.items", "i")
            ->where("cc.id IN (:ids)")
            ->setParameter("ids", $ids)
            ->groupBy("cc.id")
            ->getQuery()
            ->getScalarResult();
        return array_map("intval", array_column($rows, "nbCard", "id"));
    }
}
