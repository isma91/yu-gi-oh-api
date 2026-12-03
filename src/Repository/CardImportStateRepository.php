<?php

namespace App\Repository;

use App\Entity\Card;
use App\Entity\CardImportState;
use App\Entity\CardPicture;
use DateTime;
use DateTimeInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CardImportState>
 */
class CardImportStateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardImportState::class);
    }

    /**
     * Cards of a page matching one of their identifiers, with their import state
     * @param int[] $konamiIds
     * @param int[] $ygoprodeckIds
     * @param int[] $pictureIds
     * @return array{cards: array<int, array>, byPictureId: array<int, int>}
     */
    public function findForPage(array $konamiIds, array $ygoprodeckIds, array $pictureIds): array
    {
        $byPictureId = [];
        $pictures = $this->getEntityManager()->createQuery(
            "SELECT p.idYGO, IDENTITY(p.card) AS cardId FROM " . CardPicture::class . " p WHERE p.idYGO IN (:ids)"
        )->setParameter("ids", $pictureIds ?: [0])->getArrayResult();
        foreach ($pictures as $picture) {
            $byPictureId[$picture["idYGO"]] = (int)$picture["cardId"];
        }
        $rows = $this->getEntityManager()->createQuery(
            "SELECT c.id, c.konamiId, c.ygoprodeckId, c.removedAt, s.sourceHash, s.ygoresourcesSyncedAt, s.failures
            FROM " . Card::class . " c LEFT JOIN " . CardImportState::class . " s WITH s.card = c
            WHERE c.konamiId IN (:konamiIds) OR c.ygoprodeckId IN (:ygoprodeckIds) OR c.id IN (:cardIds)"
        )
            ->setParameter("konamiIds", $konamiIds ?: [0])
            ->setParameter("ygoprodeckIds", $ygoprodeckIds ?: [0])
            ->setParameter("cardIds", array_values($byPictureId) ?: [0])
            ->getArrayResult();
        $cards = [];
        foreach ($rows as $row) {
            $cards[$row["id"]] = $row;
        }
        return ["cards" => $cards, "byPictureId" => $byPictureId];
    }

    /**
     * @param int[] $cardIds
     */
    public function markSeen(array $cardIds, string $version): void
    {
        foreach (array_chunk($cardIds, 1000) as $chunk) {
            $this->createQueryBuilder("s")
                ->update()
                ->set("s.seenInVersion", ":version")
                ->where("IDENTITY(s.card) IN (:ids)")
                ->setParameter("version", $version)
                ->setParameter("ids", $chunk)
                ->getQuery()
                ->execute();
        }
    }

    /**
     * Cards not seen during the complete pass of this version are gone from the source
     * @return int[] card ids
     */
    public function markRemovedNotSeen(string $version): array
    {
        $ids = array_map("intval", array_column($this->getEntityManager()->createQuery(
            "SELECT c.id FROM " . Card::class . " c JOIN " . CardImportState::class . " s WITH s.card = c
            WHERE c.removedAt IS NULL AND (s.seenInVersion IS NULL OR s.seenInVersion != :version)"
        )->setParameter("version", $version)->getArrayResult(), "id"));
        foreach (array_chunk($ids, 1000) as $chunk) {
            $this->getEntityManager()->createQuery("UPDATE " . Card::class . " c SET c.removedAt = :now WHERE c.id IN (:ids)")
                ->setParameter("now", new DateTime())
                ->setParameter("ids", $chunk)
                ->execute();
        }
        return $ids;
    }

    /**
     * Cards with a technical failure or not synced with YGOResources yet, oldest first
     * @param string[] $delayedFailures failures only retried when the last attempt is older than $delayedBefore
     * @return array<array{cardId: int, ygoprodeckId: int}>
     */
    public function findPending(int $limit, array $delayedFailures, DateTimeInterface $delayedBefore): array
    {
        return $this->getEntityManager()->createQuery(
            "SELECT IDENTITY(s.card) AS cardId, c.ygoprodeckId FROM " . CardImportState::class . " s JOIN s.card c
            WHERE c.removedAt IS NULL AND (
                (s.failures != '[]' AND (s.failures NOT IN (:delayedFailures) OR s.updatedAt < :delayedBefore))
                OR (c.konamiId IS NOT NULL AND s.ygoresourcesSyncedAt IS NULL)
            )
            ORDER BY s.updatedAt ASC"
        )
            ->setParameter("delayedFailures", array_map(fn($failure) => json_encode([$failure]), $delayedFailures))
            ->setParameter("delayedBefore", $delayedBefore)
            ->setMaxResults($limit)
            ->getArrayResult();
    }

    /**
     * @param int[] $konamiIds
     */
    public function invalidateYgoResources(array $konamiIds): void
    {
        foreach (array_chunk($konamiIds, 1000) as $chunk) {
            $cardIds = array_column($this->getEntityManager()->createQuery(
                "SELECT c.id FROM " . Card::class . " c WHERE c.konamiId IN (:ids)"
            )->setParameter("ids", $chunk)->getArrayResult(), "id");
            if (empty($cardIds) === TRUE) {
                continue;
            }
            $this->createQueryBuilder("s")
                ->update()
                ->set("s.ygoresourcesSyncedAt", "NULL")
                ->where("IDENTITY(s.card) IN (:ids)")
                ->setParameter("ids", $cardIds)
                ->getQuery()
                ->execute();
        }
    }
}
