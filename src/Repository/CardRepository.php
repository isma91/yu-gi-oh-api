<?php

namespace App\Repository;

use App\Entity\Card;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use App\Entity\CardPrint;
use App\Entity\CardTranslation;
use Doctrine\ORM\QueryBuilder;
use Doctrine\DBAL\ArrayParameterType;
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
    public const RANGE_FIELDS = ["atk", "def", "level", "rank", "linkRating", "pendulumScale", "tcgReleaseDate", "ocgReleaseDate"];
    public const SORT_FIELDS = [
        "name", "atk", "def", "level", "rank", "linkRating", "pendulumScale", "tcgReleaseDate", "ocgReleaseDate",
        "category", "subCategory", "type", "attribute",
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Card::class);
    }

    /**
     * @param string[] $uuids
     * @return array<string, Card> by uuid, unknown or malformed uuids are just missing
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
        $entities = $this->createQueryBuilder("c")->addSelect("pic")->leftJoin("c.pictures", "pic")
            ->where("c.uuid IN (:uuids)")
            ->setParameter("uuids", $binaries, ArrayParameterType::BINARY)
            ->getQuery()
            ->getResult();
        foreach ($entities as $entity) {
            $result[$entity->getUuid()->toRfc4122()] = $entity;
        }
        return $result;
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

    /**
     * Filters on to-many relations are subqueries so a card is never returned twice,
     * several values of one filter: any of them (or all of them with the "All" flag), different filters: all of them
     * @return array{ids: int[], total: int}
     */
    public function search(array $filter, array $sorts, int $page, int $limit): array
    {
        $qb = $this->createQueryBuilder("c")->select("c.id");
        $this->addSearchFilters($qb, $filter);
        $total = (int)(clone $qb)->select("COUNT(c.id)")->getQuery()->getSingleScalarResult();
        $this->addSearchSorts($qb, $filter, $sorts);
        $ids = $qb->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getScalarResult();
        return ["ids" => array_map("intval", array_column($ids, "id")), "total" => $total];
    }

    /**
     * Cards serialized in search_card with 2 queries, in the order of the ids
     * @param int[] $ids
     * @return Card[]
     */
    public function findSearchResults(array $ids): array
    {
        if (empty($ids) === TRUE) {
            return [];
        }
        $cards = $this->createQueryBuilder("c")
            ->addSelect("cat", "sub", "type", "attr", "t", "pic")
            ->leftJoin("c.category", "cat")
            ->leftJoin("c.subCategory", "sub")
            ->leftJoin("c.type", "type")
            ->leftJoin("c.attribute", "attr")
            ->leftJoin("c.translations", "t")
            ->leftJoin("c.pictures", "pic")
            ->where("c.id IN (:ids)")
            ->setParameter("ids", $ids)
            ->getQuery()
            ->getResult();
        $this->createQueryBuilder("c")
            ->addSelect("st", "a", "la")
            ->leftJoin("c.subTypes", "st")
            ->leftJoin("c.archetypes", "a")
            ->leftJoin("c.linkArrows", "la")
            ->where("c.id IN (:ids)")
            ->setParameter("ids", $ids)
            ->getQuery()
            ->getResult();
        $byId = [];
        foreach ($cards as $card) {
            $byId[$card->getId()] = $card;
        }
        return array_values(array_filter(array_map(fn(int $id) => $byId[$id] ?? NULL, $ids)));
    }

    /**
     * Min and max of every numeric and date field, for the bounds of the search form
     */
    public function findSearchBounds(): array
    {
        $fields = ["atk", "def", "level", "rank", "linkRating", "pendulumScale", "tcgReleaseDate", "ocgReleaseDate"];
        $select = [];
        foreach ($fields as $field) {
            $select[] = sprintf("MIN(c.%1\$s) AS %1\$sMin", $field);
            $select[] = sprintf("MAX(c.%1\$s) AS %1\$sMax", $field);
        }
        $row = $this->createQueryBuilder("c")
            ->select(implode(", ", $select))
            ->where("c.removedAt IS NULL")
            ->getQuery()
            ->getSingleResult();
        $bounds = [];
        foreach ($fields as $field) {
            $bounds[$field] = ["min" => $row[$field . "Min"], "max" => $row[$field . "Max"]];
        }
        return $bounds;
    }

    private function addSearchFilters(QueryBuilder $qb, array $filter): void
    {
        if (($filter["includeRemoved"] ?? NULL) !== 1) {
            $qb->andWhere("c.removedAt IS NULL");
        }
        if (empty($filter["text"]) === FALSE) {
            $fields = ["t1.slugName"];
            if (($filter["searchDescription"] ?? NULL) === 1) {
                $fields = [...$fields, "t1.slugDescription", "t1.slugPendulumDescription"];
            }
            $conditions = implode(" OR ", array_map(fn(string $field) => $field . " LIKE :text", $fields));
            $qb->andWhere(sprintf("EXISTS (SELECT t1.id FROM %s t1 WHERE t1.card = c AND (%s))", CardTranslation::class, $conditions))
                ->setParameter("text", "%" . $filter["text"] . "%");
        }
        foreach (["category", "subCategory", "type", "attribute"] as $field) {
            if (empty($filter[$field]) === FALSE) {
                $qb->andWhere(sprintf("IDENTITY(c.%1\$s) IN (:%1\$s)", $field))->setParameter($field, $filter[$field]);
            }
        }
        foreach (["subType" => "subTypes", "archetype" => "archetypes", "linkArrow" => "linkArrows", "format" => "formats"] as $field => $relation) {
            if (empty($filter[$field]) === TRUE) {
                continue;
            }
            if (($filter[$field . "All"] ?? NULL) === 1) {
                $qb->andWhere(sprintf(
                    "(SELECT COUNT(r_%1\$s.id) FROM %2\$s c_%1\$s JOIN c_%1\$s.%3\$s r_%1\$s WHERE c_%1\$s = c AND r_%1\$s.id IN (:%1\$s)) = :%1\$sCount",
                    $field, Card::class, $relation
                ))->setParameter($field . "Count", count(array_unique($filter[$field])));
            } else {
                $qb->andWhere(sprintf(
                    "c.id IN (SELECT c_%1\$s.id FROM %2\$s c_%1\$s JOIN c_%1\$s.%3\$s r_%1\$s WHERE r_%1\$s.id IN (:%1\$s))",
                    $field, Card::class, $relation
                ));
            }
            $qb->setParameter($field, $filter[$field]);
        }
        $printConditions = [];
        foreach (["set" => "IDENTITY(p.set) IN (:set)", "rarity" => "IDENTITY(p.rarity) IN (:rarity)", "printLanguage" => "p.language IN (:printLanguage)"] as $field => $condition) {
            if (empty($filter[$field]) === FALSE) {
                $printConditions[] = $condition;
                $qb->setParameter($field, $filter[$field]);
            }
        }
        if (empty($printConditions) === FALSE) {
            $qb->andWhere(sprintf("c.id IN (SELECT IDENTITY(p.card) FROM %s p WHERE %s)", CardPrint::class, implode(" AND ", $printConditions)));
        }
        foreach (self::RANGE_FIELDS as $field) {
            foreach (["Min" => ">=", "Max" => "<="] as $suffix => $operator) {
                if (isset($filter[$field . $suffix]) === TRUE) {
                    $qb->andWhere(sprintf("c.%s %s :%s%s", $field, $operator, $field, $suffix))->setParameter($field . $suffix, $filter[$field . $suffix]);
                }
            }
        }
        foreach (["isEffect", "isPendulum", "isAtkUnknown", "isDefUnknown"] as $field) {
            if (isset($filter[$field]) === TRUE) {
                $qb->andWhere(sprintf("c.%1\$s = :%1\$s", $field))->setParameter($field, $filter[$field] === 1);
            }
        }
    }

    /**
     * Empty values are always last, an unknown ATK/DEF ("?") is above every number
     * @param array<array{field: string, direction: string}> $sorts
     */
    private function addSearchSorts(QueryBuilder $qb, array $filter, array $sorts): void
    {
        $language = $filter["sortLanguage"] ?? "en";
        if (empty($sorts) === TRUE && empty($filter["text"]) === FALSE) {
            $qb->addSelect(sprintf(
                "(SELECT MIN(CASE WHEN t2.slugName = :exact THEN 0 WHEN t2.slugName LIKE :prefix THEN 1 WHEN t2.slugName LIKE :text THEN 2 ELSE 3 END)
                FROM %s t2 WHERE t2.card = c) AS HIDDEN relevance",
                CardTranslation::class
            ))
                ->setParameter("exact", $filter["text"])
                ->setParameter("prefix", $filter["text"] . "%")
                ->setParameter("text", "%" . $filter["text"] . "%")
                ->addOrderBy("relevance", "ASC");
        }
        if (empty($sorts) === TRUE) {
            $sorts = [["field" => "name", "direction" => "ASC"]];
        }
        $suffix = $language === "fr" ? "Fr" : "En";
        foreach ($sorts as $index => ["field" => $field, "direction" => $direction]) {
            $expressions = match ($field) {
                "name" => ["ts.slugName"],
                "atk", "def" => [sprintf("c.is%sUnknown", ucfirst($field)), "c." . $field],
                "category", "subCategory", "type", "attribute" => [sprintf("sort_%s.slugName%s", $field, $suffix)],
                default => ["c." . $field],
            };
            if ($field === "name" && in_array("ts", $qb->getAllAliases(), TRUE) === FALSE) {
                $qb->leftJoin("c.translations", "ts", "WITH", "ts.language = :sortLanguage")->setParameter("sortLanguage", $language);
            }
            if (in_array($field, ["category", "subCategory", "type", "attribute"], TRUE) === TRUE) {
                $qb->leftJoin("c." . $field, "sort_" . $field);
            }
            $last = end($expressions);
            $isUnknown = in_array($field, ["atk", "def"], TRUE) ? sprintf(" AND c.is%sUnknown = false", ucfirst($field)) : "";
            $qb->addSelect(sprintf("CASE WHEN %s IS NULL%s THEN 1 ELSE 0 END AS HIDDEN empty%d", $last, $isUnknown, $index))
                ->addOrderBy("empty" . $index, "ASC");
            foreach ($expressions as $expression) {
                $qb->addOrderBy($expression, $direction);
            }
        }
        $qb->addOrderBy("c.id", "ASC");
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
