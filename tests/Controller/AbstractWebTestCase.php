<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use App\DataFixtures\CardTestFixtures;
use App\Entity\Card;
use JsonException;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Needs the test database with the fixtures groups user-test, country and card-test (see readme)
 */
abstract class AbstractWebTestCase extends WebTestCase
{
    public const REQUEST_GET = "GET";
    public const REQUEST_POST = "POST";
    public const REQUEST_PUT = "PUT";
    public const REQUEST_DELETE = "DELETE";

    /**
     * Same values as UserTestFixtures
     */
    public const USER_CREDENTIALS = [
        "user" => ["username" => "test-user", "password" => "password123"],
        "admin" => ["username" => "test-admin", "password" => "password123"],
    ];

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
    }

    /**
     * @return array{status: int, content: mixed}
     * @throws JsonException
     */
    protected function request(string $method, string $url, array $data = [], ?string $jwt = NULL): array
    {
        $headers = $jwt === NULL ? [] : ["HTTP_AUTHORIZATION" => "Bearer " . $jwt];
        $this->client->request($method, $url, $data, [], $headers);
        $response = $this->client->getResponse();
        $content = match (TRUE) {
            $response instanceof BinaryFileResponse => $response->getFile(),
            $response instanceof JsonResponse => json_decode((string)$response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR),
            default => $response->getContent(),
        };
        return ["status" => $response->getStatusCode(), "content" => $content];
    }

    /**
     * @return array{jwt: string, refreshToken: string, role: string, username: string}
     * @throws JsonException
     */
    protected function login(bool $isAdmin = FALSE): array
    {
        ["status" => $status, "content" => $content] = $this->request(
            self::REQUEST_POST,
            "/user/login",
            self::USER_CREDENTIALS[$isAdmin === TRUE ? "admin" : "user"]
        );
        self::assertSame(Response::HTTP_OK, $status);
        return $content["data"]["userInfo"];
    }

    /**
     * @throws JsonException
     */
    protected function getJwt(bool $isAdmin = FALSE): string
    {
        return $this->login($isAdmin)["jwt"];
    }

    /**
     * @throws JsonException
     */
    protected function assertStatus(int $expected, string $method, string $url, array $data = [], ?string $jwt = NULL): mixed
    {
        $result = $this->request($method, $url, $data, $jwt);
        self::assertSame($expected, $result["status"], $method . " " . $url);
        return $result["content"];
    }

    /**
     * List route protected by JWT and returning at least one element
     * @throws JsonException
     */
    protected function assertProtectedList(string $url, string $fieldName): array
    {
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, $url);
        $content = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, $url, [], $this->getJwt());
        self::assertNotEmpty($content["data"][$fieldName]);
        return $content["data"][$fieldName];
    }

    protected function findFixtureCard(int $ygoprodeckId = 89631139): Card
    {
        $card = static::getContainer()->get("doctrine")->getRepository(Card::class)->findOneBy(["ygoprodeckId" => $ygoprodeckId]);
        self::assertNotNull($card, "Fixture card " . $ygoprodeckId . " missing, load the card-test fixtures");
        return $card;
    }

    protected function getFixtureSetName(): string
    {
        return CardTestFixtures::SET_NAME;
    }
}
