<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\HttpFoundation\Response;

class CardControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    public function testBaseRouteNotFound(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/card");
    }

    /**
     * @throws JsonException
     */
    public function testRandomIsPublic(): void
    {
        $content = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/card/random");
        self::assertNotEmpty($content["data"]["card"]["uuid"]);
        self::assertArrayHasKey("en", $content["data"]["card"]["translations"]);
    }

    /**
     * @throws JsonException
     */
    public function testInfo(): void
    {
        $url = "/card/info/" . $this->findFixtureCard()->getUuid()->toRfc4122();
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, $url);
        $card = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, $url, [], $this->getJwt())["data"]["card"];
        self::assertSame("Blue-Eyes White Dragon", $card["translations"]["en"]["name"]);
        self::assertSame("Dragon Blanc aux Yeux Bleus", $card["translations"]["fr"]["name"]);
        self::assertSame("Monstre", $card["category"]["nameFr"]);
        self::assertSame(3000, $card["atk"]);
        self::assertSame(["TCG", "OCG"], array_column($card["formats"], "name"));
        self::assertContains("LOB-001", array_column($card["prints"], "code"));
        self::assertStringContainsString($card["pictures"][0]["uuid"], (string)$card["pictures"][0]["pictureUrl"]);
    }

    /**
     * @throws JsonException
     */
    public function testInfoUnknownCard(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/card/info/01a22bf4-27a7-7388-a117-000000000000", [], $this->getJwt());
    }

    /**
     * @throws JsonException
     */
    public function testInfoBadUuid(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/card/info/not-a-uuid", [], $this->getJwt());
    }
}
