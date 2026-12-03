<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\Response;

class CardPictureControllerTest extends AbstractWebTestCase
{
    protected function tearDown(): void
    {
        (new Filesystem())->remove(static::getContainer()->getParameter("CARD_UPLOAD_DIR"));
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
        $uploadDir = static::getContainer()->getParameter("CARD_UPLOAD_DIR");
        $filesystem = new Filesystem();
        $filesystem->copy(static::getContainer()->getParameter("UPLOAD_DIR") . "/card/default.png", $uploadDir . "/default.png");
        $filesystem->dumpFile($uploadDir . "/" . $uuid . "/picture_small.jpg", "small");

        $file = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/card-picture/display/" . $uuid . "/picture_small.jpg");
        self::assertInstanceOf(File::class, $file);
        self::assertSame("small", $file->getContent());

        $missing = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/card-picture/display/" . $uuid . "/artwork.jpg");
        self::assertSame("default.png", $missing->getFilename());

        $notAllowed = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/card-picture/display/" . $uuid . "/..%2F..%2F..%2F.env");
        self::assertSame("default.png", $notAllowed->getFilename());
    }
}
