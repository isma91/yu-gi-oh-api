<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\HttpFoundation\Response;

class CategoryControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    public function testBaseRouteNotFound(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/category");
    }

    /**
     * @throws JsonException
     */
    public function testGetAll(): void
    {
        $items = $this->assertProtectedList("/category/all", "category");
        $monster = array_values(array_filter($items, fn(array $item) => $item["slugNameEn"] === "monster"))[0];
        self::assertSame("Monstre", $monster["nameFr"]);
        self::assertContains("link", array_column($monster["subCategories"], "slugNameEn"));
    }
}
