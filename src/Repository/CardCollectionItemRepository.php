<?php

namespace App\Repository;

use App\Entity\CardCollectionItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CardCollectionItem>
 *
 * @method CardCollectionItem|null find($id, $lockMode = null, $lockVersion = null)
 * @method CardCollectionItem|null findOneBy(array $criteria, array $orderBy = null)
 * @method CardCollectionItem[]    findAll()
 * @method CardCollectionItem[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CardCollectionItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardCollectionItem::class);
    }
}
