<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use JsonException;
use Symfony\Component\HttpFoundation\Response;

class SubTypeControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    public function testBaseRouteNotFound(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/sub-type");
    }

    /**
     * @throws JsonException
     */
    public function testGetAll(): void
    {
        $items = $this->assertProtectedList("/sub-type/all", "subType");
    }
}
