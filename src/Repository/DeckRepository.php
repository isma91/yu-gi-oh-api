<?php

namespace App\Repository;

use App\Entity\Deck;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use App\Entity\Card;
use App\Entity\User;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<Deck>
 *
 * @method Deck|null find($id, $lockMode = null, $lockVersion = null)
 * @method Deck|null findOneBy(array $criteria, array $orderBy = null)
 * @method Deck[]    findAll()
 * @method Deck[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class DeckRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Deck::class);
    }

    /**
     * Everything serialized in the info route with 2 queries, the card collections are loaded apart
     */
    public function findInfo(string $uuid): ?Deck
    {
        $qb = $this->createQueryBuilder("d")
            ->addSelect("u", "cover", "dc", "c", "t", "pic", "cat", "sub", "type", "attr", "dcpic")
            ->innerJoin("d.user", "u")
            ->leftJoin("d.picture", "cover")
            ->leftJoin("d.deckCards", "dc")
            ->leftJoin("dc.card", "c")
            ->leftJoin("c.translations", "t")
            ->leftJoin("c.pictures", "pic")
            ->leftJoin("c.category", "cat")
            ->leftJoin("c.subCategory", "sub")
            ->leftJoin("c.type", "type")
            ->leftJoin("c.attribute", "attr");
        foreach ([["dc.picture", "dcpic"]] as [$relation, $joinAlias]) {
            $qb->leftJoin($relation, $joinAlias);
        }
        $found = $qb->where("d.uuid = :uuid")
            ->setParameter("uuid", Uuid::fromString($uuid), "uuid")
            ->getQuery()
            ->getOneOrNullResult();
        if ($found === NULL) {
            return NULL;
        }
        $this->getEntityManager()->createQuery(
            "SELECT c, st, a, la FROM " . Card::class . " c LEFT JOIN c.subTypes st LEFT JOIN c.archetypes a LEFT JOIN c.linkArrows la
            WHERE c.id IN (SELECT IDENTITY(i.card) FROM " . Deck::class . " x JOIN x.deckCards i WHERE x.id = :id)"
        )->setParameter("id", $found->getId())->getResult();
        return $found;
    }

    /**
     * @return array{items: Deck[], total: int}
     */
    public function searchByUser(User $user, ?string $text, array $sorts, int $page, int $limit): array
    {
        $qb = $this->createQueryBuilder("d")
            ->addSelect("cover")
            ->leftJoin("d.picture", "cover")
            ->where("d.user = :user")
            ->setParameter("user", $user);
        if (empty($text) === FALSE) {
            $qb->andWhere("d.slugName LIKE :text")->setParameter("text", "%" . $text . "%");
        }
        $total = (int)(clone $qb)->select("COUNT(d.id)")->resetDQLPart("join")->getQuery()->getSingleScalarResult();
        foreach ($sorts ?: [["field" => "updatedAt", "direction" => "DESC"]] as ["field" => $field, "direction" => $direction]) {
            $qb->addOrderBy("d." . ($field === "name" ? "slugName" : $field), $direction);
        }
        $items = $qb->addOrderBy("d.id", "ASC")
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
        $rows = $this->createQueryBuilder("d")
            ->select("d.id", "SUM(i.quantity) AS nbCard")
            ->innerJoin("d.deckCards", "i")
            ->where("d.id IN (:ids)")
            ->setParameter("ids", $ids)
            ->groupBy("d.id")
            ->getQuery()
            ->getScalarResult();
        return array_map("intval", array_column($rows, "nbCard", "id"));
    }
}
