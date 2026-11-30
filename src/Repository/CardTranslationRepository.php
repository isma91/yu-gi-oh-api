<?php

namespace App\Repository;

use App\Entity\CardTranslation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CardTranslation>
 *
 * @method CardTranslation|null find($id, $lockMode = null, $lockVersion = null)
 * @method CardTranslation|null findOneBy(array $criteria, array $orderBy = null)
 * @method CardTranslation[]    findAll()
 * @method CardTranslation[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CardTranslationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardTranslation::class);
    }
}
