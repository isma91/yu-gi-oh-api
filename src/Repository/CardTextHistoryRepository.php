<?php

namespace App\Repository;

use App\Entity\CardTextHistory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CardTextHistory>
 *
 * @method CardTextHistory|null find($id, $lockMode = null, $lockVersion = null)
 * @method CardTextHistory|null findOneBy(array $criteria, array $orderBy = null)
 * @method CardTextHistory[]    findAll()
 * @method CardTextHistory[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CardTextHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardTextHistory::class);
    }
}
