<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\HttpFoundation\Response;

class CardCollectionControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    public function testCollectionLifecycle(): void
    {
        $owner = $this->getJwt();
        $other = $this->getJwt(TRUE);
        $blueEyes = $this->findFixtureCard();
        $frenchPrint = $blueEyes->getPrints()->filter(fn($print) => $print->getCode() === "LOB-F001")->first();
        $collection = $this->assertStatus(Response::HTTP_OK, self::REQUEST_POST, "/card-collection/create", [
            "name" => "Classeur",
            "cards" => [
                ["card" => $blueEyes->getUuid()->toRfc4122(), "print" => $frenchPrint->getId(), "quantity" => 2, "condition" => "near-mint", "edition" => "1st-edition"],
                ["card" => $blueEyes->getUuid()->toRfc4122(), "print" => $frenchPrint->getId(), "quantity" => 1, "condition" => "near-mint", "edition" => "1st-edition"],
                ["card" => $blueEyes->getUuid()->toRfc4122(), "quantity" => 1],
            ],
        ], $owner)["data"]["cardCollection"];
        $items = array_map(fn(array $item) => [$item["quantity"], $item["print"]["code"] ?? NULL, $item["condition"], $item["edition"]], $collection["items"]);
        self::assertSame([[3, "LOB-F001", "near-mint", "1st-edition"], [1, NULL, NULL, NULL]], $items);
        self::assertSame($this->getFixtureSetName(), $collection["items"][0]["print"]["set"]["name"]);

        $url = "/card-collection/info/" . $collection["uuid"];
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, $url, [], $owner);
        $list = $this->assertStatus(Response::HTTP_OK, self::REQUEST_POST, "/search/card-collection-current-user", [], $owner)["data"];
        self::assertContains(4, array_column($list["cardCollections"], "nbCard"));
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_DELETE, "/card-collection/delete/" . $collection["uuid"], [], $other);
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_DELETE, "/card-collection/delete/" . $collection["uuid"], [], $owner);
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, $url, [], $owner);
    }

    /**
     * @throws JsonException
     */
    public function testBadItems(): void
    {
        $jwt = $this->getJwt();
        $blueEyes = $this->findFixtureCard();
        $pot = $this->findFixtureCard(55144522)->getUuid()->toRfc4122();
        $printId = $blueEyes->getPrints()->first()->getId();
        $cases = [
            [["card" => $pot, "print" => $printId], "Card 0: print not found for this card."],
            [["card" => $pot, "condition" => "abime"], "Card 0: condition must be one of mint, near-mint, excellent, good, light-played, played, poor."],
            [["card" => $pot, "edition" => "2nd"], "Card 0: edition must be one of 1st-edition, unlimited, limited."],
        ];
        foreach ($cases as [$item, $error]) {
            $content = $this->assertStatus(Response::HTTP_BAD_REQUEST, self::REQUEST_POST, "/card-collection/create", ["name" => "x", "cards" => [$item]], $jwt);
            self::assertSame($error, $content["error"]);
        }
    }
}
