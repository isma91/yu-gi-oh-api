<?php

namespace App\Repository;

use App\Entity\LinkArrow;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LinkArrow>
 *
 * @method LinkArrow|null find($id, $lockMode = null, $lockVersion = null)
 * @method LinkArrow|null findOneBy(array $criteria, array $orderBy = null)
 * @method LinkArrow[]    findAll()
 * @method LinkArrow[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class LinkArrowRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LinkArrow::class);
    }
}
