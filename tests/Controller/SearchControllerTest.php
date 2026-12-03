<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\HttpFoundation\Response;

class SearchControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    private function search(array $data, int $status = Response::HTTP_OK): array
    {
        return $this->assertStatus($status, self::REQUEST_POST, "/search/card", $data, $this->getJwt());
    }

    private function names(array $content): array
    {
        return array_map(fn(array $card) => $card["translations"]["en"]["name"], $content["data"]["cards"]);
    }

    /**
     * @throws JsonException
     */
    public function testFilters(): void
    {
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, "/search/filters");
        $filters = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/search/filters", [], $this->getJwt())["data"]["filters"];
        foreach (["category", "type", "subType", "attribute", "linkArrow", "archetype", "format", "rarity", "set", "printLanguage", "bounds", "sort"] as $key) {
            self::assertArrayHasKey($key, $filters);
        }
        self::assertSame(["min" => 0, "max" => 3000], $filters["bounds"]["atk"]);
        self::assertContains("fr", $filters["printLanguage"]);
        self::assertMatchesRegularExpression("/^\\d{4}-\\d{2}-\\d{2}T/", (string)$filters["set"][0]["releaseDate"]);
    }

    /**
     * @throws JsonException
     */
    public function testTextInFrenchAndEnglish(): void
    {
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_POST, "/search/card", ["text" => "dragon"]);
        self::assertSame(["Blue-Eyes White Dragon"], $this->names($this->search(["text" => "yeux bleus"])));
        self::assertSame(["Blue-Eyes White Dragon"], $this->names($this->search(["text" => "Blue Eyes"])));
        self::assertSame([], $this->names($this->search(["text" => "piochez"])));
        self::assertSame(["Pot of Greed"], $this->names($this->search(["text" => "piochez", "searchDescription" => 1])));
    }

    /**
     * @throws JsonException
     */
    public function testFiltersAreCombined(): void
    {
        $filters = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/search/filters", [], $this->getJwt())["data"]["filters"];
        $ids = fn(string $list, string $field, string $value) => array_column(array_filter($filters[$list], fn($item) => $item[$field] === $value), "id");
        $monster = $ids("category", "slugNameEn", "monster")[0];
        self::assertSame(["Ash Blossom & Joyous Spring"], $this->names($this->search(["category" => $monster, "subType" => $ids("subType", "slugNameEn", "tuner")[0]])));
        self::assertSame(["Blue-Eyes White Dragon"], $this->names($this->search(["category" => $monster, "levelMin" => 7, "isEffect" => 0])));
        $arrows = implode(",", [$ids("linkArrow", "slugNameEn", "top")[0], $ids("linkArrow", "slugNameEn", "bottom-left")[0]]);
        self::assertSame(["Decode Talker"], $this->names($this->search(["linkArrow" => $arrows, "linkArrowAll" => 1])));
        $set = $ids("set", "code", "LOB")[0];
        self::assertSame(["Blue-Eyes White Dragon"], $this->names($this->search(["set" => $set, "printLanguage" => "fr"])));
        self::assertSame(["Abyss Actor - Comic Relief", "Ash Blossom & Joyous Spring", "Decode Talker"], $this->names($this->search(["tcgReleaseDateMin" => "2017-01-01", "sort" => "name:asc"])));
        self::assertSame(["Ash Blossom & Joyous Spring", "Decode Talker"], $this->names($this->search(["tcgReleaseDateMin" => "2017-01-01", "tcgReleaseDateMax" => "2017-12-31", "sort" => "name:asc"])));
    }

    /**
     * @throws JsonException
     */
    public function testSortAndPagination(): void
    {
        $content = $this->search(["sort" => "atk:desc", "limit" => 2]);
        self::assertSame(["Blue-Eyes White Dragon", "Decode Talker"], $this->names($content));
        self::assertSame(6, $content["data"]["total"]);
        self::assertEqualsCanonicalizing(["Ancient Gear Token", "Pot of Greed"], array_slice($this->names($this->search(["sort" => "atk:desc"])), -2), "no ATK is last");
        self::assertSame(["Ash Blossom & Joyous Spring"], $this->names($this->search(["sort" => "atk:asc", "limit" => 1])));
        self::assertSame(["Ancient Gear Token"], $this->names($this->search(["sort" => "name:asc", "limit" => 1, "page" => 2])));
        $byFrenchName = $this->names($this->search(["sortLanguage" => "fr", "sort" => "name:asc"]));
        self::assertSame(["Abyss Actor - Comic Relief", "Blue-Eyes White Dragon", "Pot of Greed"], array_slice($byFrenchName, 0, 3), "Acteur, Dragon, Pot, then the cards without french name");
    }

    /**
     * @throws JsonException
     */
    public function testBadParameters(): void
    {
        self::assertStringStartsWith("Sort 'power:asc' not allowed", $this->search(["sort" => "power:asc"], Response::HTTP_BAD_REQUEST)["error"]);
        self::assertSame("Field 'category' must be a list of int", $this->search(["category" => "1,abc"], Response::HTTP_BAD_REQUEST)["error"]);
        self::assertSame("Field 'tcgReleaseDateMin' is not in the waited date format", $this->search(["tcgReleaseDateMin" => "2020-13-45"], Response::HTTP_BAD_REQUEST)["error"]);
    }

    /**
     * @throws JsonException
     */
    public function testSet(): void
    {
        $content = $this->assertStatus(Response::HTTP_OK, self::REQUEST_POST, "/search/set", ["text" => "LOB"], $this->getJwt());
        self::assertContains($this->getFixtureSetName(), array_column($content["data"]["sets"], "name"));
    }
}
