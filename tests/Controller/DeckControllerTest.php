<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\HttpFoundation\Response;

class DeckControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    public function testDeckLifecycle(): void
    {
        $owner = $this->getJwt();
        $other = $this->getJwt(TRUE);
        $blueEyes = $this->findFixtureCard();
        $pot = $this->findFixtureCard(55144522);
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_POST, "/deck/create", ["name" => "x"]);
        $deck = $this->assertStatus(Response::HTTP_OK, self::REQUEST_POST, "/deck/create", [
            "name" => "Dragons",
            "cards" => [
                ["card" => $blueEyes->getUuid()->toRfc4122(), "zone" => "main-deck", "quantity" => 3, "picture" => $blueEyes->getPictures()->first()->getUuid()->toRfc4122()],
                ["card" => $blueEyes->getUuid()->toRfc4122(), "zone" => "side-deck", "quantity" => 1],
                ["card" => $pot->getUuid()->toRfc4122(), "zone" => "main-deck", "quantity" => 1],
                ["card" => $pot->getUuid()->toRfc4122(), "zone" => "main-deck", "quantity" => 1],
            ],
        ], $owner)["data"]["deck"];
        self::assertFalse($deck["isPublic"]);
        self::assertCount(3, $deck["deckCards"]);
        self::assertFalse($deck["validation"]["isValid"]);
        self::assertSame(["MAIN_DECK_TOO_SMALL", "TOO_MANY_COPIES"], array_column($deck["validation"]["errors"], "code"));
        self::assertSame(5, $deck["validation"]["errors"][0]["count"]);
        self::assertSame(4, $deck["validation"]["errors"][1]["count"]);

        $url = "/deck/info/" . $deck["uuid"];
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, $url, [], $owner);
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, $url, [], $other, "admin can see a private deck");
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_POST, "/deck/edit/" . $deck["uuid"], ["name" => "x"], $other);

        $edited = $this->assertStatus(Response::HTTP_OK, self::REQUEST_POST, "/deck/edit/" . $deck["uuid"], [
            "name" => "Dragons v2", "isPublic" => "true", "picture" => $blueEyes->getPictures()->first()->getUuid()->toRfc4122(),
            "cards" => [["card" => $pot->getUuid()->toRfc4122(), "zone" => "extra-deck", "quantity" => 16]],
        ], $owner)["data"]["deck"];
        self::assertTrue($edited["isPublic"]);
        self::assertSame(["MAIN_DECK_TOO_SMALL", "EXTRA_DECK_TOO_BIG", "TOO_MANY_COPIES"], array_column($edited["validation"]["errors"], "code"));

        $list = $this->assertStatus(Response::HTTP_OK, self::REQUEST_POST, "/search/deck-current-user", ["text" => "dragons v2"], $owner)["data"];
        self::assertSame(1, $list["total"]);
        self::assertSame(16, $list["decks"][0]["nbCard"]);
        self::assertSame($blueEyes->getPictures()->first()->getUuid()->toRfc4122(), $list["decks"][0]["picture"]["uuid"]);

        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_DELETE, "/deck/delete/" . $deck["uuid"], [], $other);
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_DELETE, "/deck/delete/" . $deck["uuid"], [], $owner);
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, $url, [], $owner);
    }

    /**
     * @throws JsonException
     */
    public function testBadCards(): void
    {
        $jwt = $this->getJwt();
        $blueEyes = $this->findFixtureCard()->getUuid()->toRfc4122();
        $pot = $this->findFixtureCard(55144522);
        $cases = [
            [["card" => "nope", "zone" => "main-deck"], "Card 0 not found."],
            [["card" => $blueEyes, "zone" => "hand"], "Card 0: zone must be one of main-deck, extra-deck, side-deck."],
            [["card" => $blueEyes, "zone" => "main-deck", "quantity" => 0], "Card 0: quantity must be between 1 and 60."],
            [["card" => $blueEyes, "zone" => "main-deck", "picture" => $pot->getPictures()->first()->getUuid()->toRfc4122()], "Card 0: picture not found for this card."],
        ];
        foreach ($cases as [$card, $error]) {
            $content = $this->assertStatus(Response::HTTP_BAD_REQUEST, self::REQUEST_POST, "/deck/create", ["name" => "x", "cards" => [$card]], $jwt);
            self::assertSame($error, $content["error"]);
        }
    }
}
