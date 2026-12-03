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

    /**
     * @return array{cards: Card[], total: int}
     */
    public function search(array $filter, array $sorts, int $page, int $limit): array
    {
        ["ids" => $ids, "total" => $total] = $this->repository->search($filter, $sorts, $page, $limit);
        return ["cards" => $this->repository->findSearchResults($ids), "total" => $total];
    }

    public function findSearchBounds(): array
    {
        return $this->repository->findSearchBounds();
    }
}
