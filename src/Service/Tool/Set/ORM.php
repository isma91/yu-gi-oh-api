<?php

namespace App\Service\Tool\Set;

use App\Entity\Set;
use App\Repository\SetRepository;
use App\Service\Tool\Abstract\AbstractORM;
use Doctrine\ORM\EntityManagerInterface;

class ORM extends AbstractORM
{
    public function __construct(EntityManagerInterface $em, SetRepository $repository)
    {
        parent::__construct($em, $repository);
    }

    public function findInfo(int $id): ?Set
    {
        return $this->repository->findInfo($id);
    }

    /**
     * @return array{sets: Set[], total: int}
     */
    public function search(array $filter, array $sorts, int $page, int $limit): array
    {
        return $this->repository->search($filter, $sorts, $page, $limit);
    }

    public function findAllForFilter(): array
    {
        return $this->repository->findAllForFilter();
    }
}
