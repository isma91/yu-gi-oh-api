<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\HttpFoundation\Response;

class TypeControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    public function testBaseRouteNotFound(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/type");
    }

    /**
     * @throws JsonException
     */
    public function testGetAll(): void
    {
        $items = $this->assertProtectedList("/type/all", "type");
        self::assertContains("demon", array_column($items, "slugNameFr"));
    }
}
