<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Set;
use JsonException;
use Symfony\Component\HttpFoundation\Response;

class SetControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    public function testBaseRouteNotFound(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/set");
    }

    /**
     * @throws JsonException
     */
    public function testInfoBadId(): void
    {
        $jwt = $this->getJwt();
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/set/info/azerty", [], $jwt);
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/set/info/-1234", [], $jwt);
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/set/info/0", [], $jwt);
    }

    /**
     * @throws JsonException
     */
    public function testInfo(): void
    {
        $set = static::getContainer()->get("doctrine")->getRepository(Set::class)->findOneBy(["name" => $this->getFixtureSetName()]);
        $url = "/set/info/" . $set->getId();
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, $url);
        $content = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, $url, [], $this->getJwt())["data"]["set"];
        self::assertSame($this->getFixtureSetName(), $content["name"]);
        $codes = array_column($content["prints"], "code");
        self::assertContains("LOB-001", $codes);
        self::assertContains("LOB-FR001", $codes);
        self::assertSame("Blue-Eyes White Dragon", $content["prints"][0]["card"]["translations"]["en"]["name"]);
    }
}
