<?php

namespace App\Tests\Repository;

use App\Entity\CardImportState;
use App\Repository\CardImportStateRepository;
use DateTime;
use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class CardImportStateRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private CardImportStateRepository $repository;
    private CardImportState $state;
    private array $initial;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->repository = $this->em->getRepository(CardImportState::class);
        $this->state = $this->repository->findOneBy([]);
        $this->initial = [$this->state->getFailures(), $this->state->getUpdatedAt(), $this->state->getYgoresourcesSyncedAt()];
    }

    protected function tearDown(): void
    {
        $this->setState(...$this->initial);
        parent::tearDown();
    }

    private function setState(array $failures, DateTimeInterface $updatedAt, ?DateTimeInterface $ygoresourcesSyncedAt = new DateTime()): void
    {
        $this->em->createQuery(
            "UPDATE " . CardImportState::class . " s
            SET s.failures = :failures, s.updatedAt = :updatedAt, s.ygoresourcesSyncedAt = :syncedAt WHERE s.id = :id"
        )
            ->setParameter("failures", json_encode($failures))
            ->setParameter("updatedAt", $updatedAt)
            ->setParameter("syncedAt", $ygoresourcesSyncedAt)
            ->setParameter("id", $this->state->getId())
            ->execute();
    }

    private function isPending(): bool
    {
        $pending = $this->repository->findPending(1000, ["picture_not_found"], new DateTime("-7 days"));
        return in_array($this->state->getCard()->getId(), array_map("intval", array_column($pending, "cardId")), TRUE);
    }

    public function testPictureNotFoundIsRetriedOnlyAfterTheDelay(): void
    {
        $this->setState(["picture_not_found"], new DateTime("-1 day"));
        $this->assertFalse($this->isPending());

        $this->setState(["picture_not_found"], new DateTime("-8 days"));
        $this->assertTrue($this->isPending());
    }

    public function testOtherFailuresAreRetriedOnEveryImport(): void
    {
        $this->setState(["picture"], new DateTime());
        $this->assertTrue($this->isPending());

        $this->setState(["picture_not_found", "ygoresources"], new DateTime());
        $this->assertTrue($this->isPending());
    }
}
