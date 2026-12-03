<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\HttpFoundation\Response;

class CardAttributeControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    public function testBaseRouteNotFound(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/card-attribute");
    }

    /**
     * @throws JsonException
     */
    public function testGetAll(): void
    {
        $items = $this->assertProtectedList("/card-attribute/all", "cardAttribute");
        self::assertContains("Lumière", array_column($items, "nameFr"));
    }
}
