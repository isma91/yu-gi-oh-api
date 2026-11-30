<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\Response;

class CardPictureControllerTest extends AbstractWebTestCase
{
    private ?string $pictureDir = NULL;

    protected function tearDown(): void
    {
        if ($this->pictureDir !== NULL) {
            (new Filesystem())->remove($this->pictureDir);
        }
        parent::tearDown();
    }

    /**
     * @throws JsonException
     */
    public function testBaseRouteNotFound(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/card-picture");
    }

    /**
     * @throws JsonException
     */
    public function testDisplay(): void
    {
        $uuid = $this->findFixtureCard()->getPictures()->first()->getUuid()->toRfc4122();
        $this->pictureDir = static::getContainer()->getParameter("CARD_UPLOAD_DIR") . "/" . $uuid;
        (new Filesystem())->dumpFile($this->pictureDir . "/picture_small.jpg", "small");

        $file = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/card-picture/display/" . $uuid . "/picture_small.jpg");
        self::assertInstanceOf(File::class, $file);
        self::assertSame("small", $file->getContent());

        $missing = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/card-picture/display/" . $uuid . "/artwork.jpg");
        self::assertSame("default.png", $missing->getFilename());

        $notAllowed = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/card-picture/display/" . $uuid . "/..%2F..%2F..%2F.env");
        self::assertSame("default.png", $notAllowed->getFilename());
    }
}
