<?php

namespace App\Tests\Service;

use App\Service\CardPicture;

class CardPictureServiceTest extends AbstractTestService
{
    private CardPicture $service;

    public function setUp(): void
    {
        $this->service = self::getService(CardPicture::class);
        parent::setUp();
    }

    public function testGetPictureOnlyServesKnownNames(): void
    {
        $uuid = "01a22bf4-27a7-7388-a117-b59e54e315d8";
        $dir = self::getContainer()->getParameter("CARD_UPLOAD_DIR");
        $this->assertSame($dir . "/default.png", $this->service->getPicture($uuid, "picture.jpg"));
        $this->assertSame($dir . "/default.png", $this->service->getPicture($uuid, "../../../.env"));
        $this->assertSame($dir . "/default.png", $this->service->getPicture($uuid, "picture.php"));
    }
}
