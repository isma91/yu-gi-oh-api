<?php

namespace App\Service\Tool\Set;

use App\Entity\Set;
use App\Repository\SetRepository;
use App\Service\Tool\Abstract\AbstractORM;
use App\Service\Tool\ORMSearch;
use Doctrine\ORM\EntityManagerInterface;

class ORM extends AbstractORM
{
    protected ORMSearch $ORMSearch;

    public function __construct(
        EntityManagerInterface $em,
        SetRepository $repository
    )
    {
        $this->ORMSearch = new ORMSearch($repository);
        parent::__construct($em, $repository);
    }

    /**
     * @return ORMSearch
     */
    public function getORMSearch(): ORMSearch
    {
        return $this->ORMSearch;
    }

    public function findInfo(int $id): ?Set
    {
        return $this->repository->findInfo($id);
    }
}
