<?php

namespace App\Service\Tool\Card;


use App\Entity\Card;
use App\Repository\CardRepository;
use App\Service\Tool\Abstract\AbstractORM;
use Doctrine\ORM\EntityManagerInterface;

class ORM extends AbstractORM
{
    public function __construct(EntityManagerInterface $em, CardRepository $repository)
    {
        parent::__construct($em, $repository);
    }

    /**
     * @return Card|null
     */
    public function findRandom(): ?Card
    {
        return $this->repository->findRandom();
    }

    public function findInfoByUuid(string $uuid): ?Card
    {
        return $this->repository->findInfoByUuid($uuid);
    }
}
