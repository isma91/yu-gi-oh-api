<?php

namespace App\Repository;

use App\Entity\CardPrint;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CardPrint>
 *
 * @method CardPrint|null find($id, $lockMode = null, $lockVersion = null)
 * @method CardPrint|null findOneBy(array $criteria, array $orderBy = null)
 * @method CardPrint[]    findAll()
 * @method CardPrint[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CardPrintRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardPrint::class);
    }

    /**
     * @return string[]
     */
    public function findLanguages(): array
    {
        return array_column($this->createQueryBuilder("p")
            ->select("DISTINCT p.language")
            ->orderBy("p.language", "ASC")
            ->getQuery()
            ->getScalarResult(), "language");
    }
}
