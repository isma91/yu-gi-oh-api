<?php

namespace App\Tests\Service;

use App\Repository\SetRepository;
use App\Service\Set;
use App\Service\Tool\Set\ORM;
use App\DataFixtures\CardTestFixtures;
use Doctrine\ORM\EntityNotFoundException;

class SetServiceTest extends AbstractTestService
{
    private Set $service;

    public function setUp(): void
    {
        $this->service = self::getService(Set::class);
        parent::setUp();
    }

    public function testSetGetORMService():void
    {
        $this->assertInstanceOf(ORM::class, $this->service->getORMService());
    }

    /**
     * @return void
     * @throws EntityNotFoundException
     */
    public function testSetGetInfo(): void
    {
        $setRepository = self::getService(SetRepository::class);
        $set = $setRepository->findInfo($setRepository->findOneBy(["name" => CardTestFixtures::SET_NAME])->getId());
        [
            "error" => $error,
            "set" => $setInfo
        ] = $this->service->getInfo($set);
        $this->assertEmpty($error);
        $this->assertSame($set->getId(), $setInfo["id"]);
        $this->assertNotEmpty($setInfo["prints"]);
    }
}
