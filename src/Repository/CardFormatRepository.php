<?php

namespace App\Repository;

use App\Entity\CardFormat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CardFormat>
 *
 * @method CardFormat|null find($id, $lockMode = null, $lockVersion = null)
 * @method CardFormat|null findOneBy(array $criteria, array $orderBy = null)
 * @method CardFormat[]    findAll()
 * @method CardFormat[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CardFormatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardFormat::class);
    }
}
