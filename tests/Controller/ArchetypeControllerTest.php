<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\HttpFoundation\Response;

class ArchetypeControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    public function testBaseRouteNotFound(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/archetype");
    }

    /**
     * @throws JsonException
     */
    public function testGetAll(): void
    {
        $items = $this->assertProtectedList("/archetype/all", "archetype");
        self::assertContains("Blue-Eyes", array_column($items, "name"));
    }
}
