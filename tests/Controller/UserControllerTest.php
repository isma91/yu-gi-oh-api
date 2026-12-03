<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\UserToken;
use JsonException;
use Symfony\Component\HttpFoundation\Response;

class UserControllerTest extends AbstractWebTestCase
{
    /**
     * @throws JsonException
     */
    public function testBaseRouteNotFound(): void
    {
        $this->assertStatus(Response::HTTP_NOT_FOUND, self::REQUEST_GET, "/user");
    }

    /**
     * @throws JsonException
     */
    public function testLoginMissingField(): void
    {
        $content = $this->assertStatus(Response::HTTP_BAD_REQUEST, self::REQUEST_POST, "/user/login");
        self::assertSame("Field 'username' is missing", $content["error"]);
        $content = $this->assertStatus(Response::HTTP_BAD_REQUEST, self::REQUEST_POST, "/user/login", ["username" => "test-user"]);
        self::assertSame("Field 'password' is missing", $content["error"]);
    }

    /**
     * @throws JsonException
     */
    public function testLoginBadCredential(): void
    {
        $this->assertStatus(Response::HTTP_BAD_REQUEST, self::REQUEST_POST, "/user/login", ["username" => "test-user", "password" => "bad-password"]);
        $this->assertStatus(Response::HTTP_BAD_REQUEST, self::REQUEST_POST, "/user/login", ["username" => "nobody", "password" => "password123"]);
    }

    /**
     * @throws JsonException
     */
    public function testLoginGivesShortJwtAndRefreshToken(): void
    {
        $userInfo = $this->login();
        self::assertSame("test-user", $userInfo["username"]);
        self::assertSame(64, strlen($userInfo["refreshToken"]));
        $payload = json_decode(base64_decode(strtr(explode(".", $userInfo["jwt"])[1], "-_", "+/")), TRUE);
        self::assertSame(["jti", "iat", "nbf", "exp"], array_keys($payload));
        self::assertSame(15 * 60, $payload["exp"] - $payload["iat"]);
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/user/basic-info", [], $userInfo["jwt"]);
    }

    /**
     * @throws JsonException
     */
    public function testInvalidJwt(): void
    {
        $jwt = $this->getJwt();
        [$header, $payload, $signature] = explode(".", $jwt);
        $data = json_decode(base64_decode(strtr($payload, "-_", "+/")), TRUE);
        $data["exp"] += 3600;
        $tampered = $header . "." . rtrim(strtr(base64_encode(json_encode($data)), "+/", "-_"), "=") . "." . $signature;
        $content = $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, "/user/basic-info", [], $tampered);
        self::assertSame("Invalid or expired token.", $content["error"]);
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, "/user/basic-info", [], "not-a-jwt");
    }

    /**
     * @throws JsonException
     */
    public function testExpiredSessionIsRejected(): void
    {
        $jwt = $this->getJwt();
        $em = static::getContainer()->get("doctrine")->getManager();
        $em->createQuery("UPDATE " . UserToken::class . " t SET t.accessExpiresAt = :past")
            ->setParameter("past", new \DateTime("-1 minute"))
            ->execute();
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, "/user/basic-info", [], $jwt);
    }

    /**
     * @throws JsonException
     */
    public function testRefreshIsOneShotAndRevokesTheOldJwt(): void
    {
        $first = $this->login();
        $content = $this->assertStatus(Response::HTTP_OK, self::REQUEST_POST, "/user/refresh-login", ["refreshToken" => $first["refreshToken"]]);
        $second = $content["data"]["userInfo"];
        self::assertNotSame($first["jwt"], $second["jwt"]);
        self::assertNotSame($first["refreshToken"], $second["refreshToken"]);
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, "/user/basic-info", [], $first["jwt"]);
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_POST, "/user/refresh-login", ["refreshToken" => $first["refreshToken"]]);
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/user/basic-info", [], $second["jwt"]);
    }

    /**
     * @throws JsonException
     */
    public function testRefreshIgnoresAnExpiredJwtInHeader(): void
    {
        $userInfo = $this->login();
        $this->client->request(self::REQUEST_POST, "/user/refresh-login", ["refreshToken" => $userInfo["refreshToken"]], [], ["HTTP_AUTHORIZATION" => "Bearer expired"]);
        self::assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
    }

    /**
     * @throws JsonException
     */
    public function testRefreshBadToken(): void
    {
        $this->assertStatus(Response::HTTP_BAD_REQUEST, self::REQUEST_POST, "/user/refresh-login");
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_POST, "/user/refresh-login", ["refreshToken" => str_repeat("a", 64)]);
    }

    /**
     * @throws JsonException
     */
    public function testLogoutRevokesJwtAndRefreshToken(): void
    {
        $userInfo = $this->login();
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/user/logout", [], $userInfo["jwt"]);
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, "/user/basic-info", [], $userInfo["jwt"]);
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_POST, "/user/refresh-login", ["refreshToken" => $userInfo["refreshToken"]]);
    }

    /**
     * @throws JsonException
     */
    public function testEditPasswordRevokesTheOtherSessions(): void
    {
        $other = $this->login();
        $current = $this->login();
        $credential = self::USER_CREDENTIALS["user"];
        $content = $this->assertStatus(Response::HTTP_BAD_REQUEST, self::REQUEST_POST, "/user/edit-password", [
            "currentPassword" => "bad-password", "password" => $credential["password"], "confirmPassword" => $credential["password"],
        ], $current["jwt"]);
        self::assertSame("Bad password", $content["error"]);
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_POST, "/user/edit-password", [
            "currentPassword" => $credential["password"], "password" => $credential["password"], "confirmPassword" => $credential["password"],
        ], $current["jwt"]);
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, "/user/basic-info", [], $other["jwt"]);
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/user/basic-info", [], $current["jwt"]);
    }

    /**
     * @throws JsonException
     */
    public function testAdminRoutes(): void
    {
        $userJwt = $this->getJwt();
        $adminJwt = $this->getJwt(TRUE);
        $this->assertStatus(Response::HTTP_FORBIDDEN, self::REQUEST_GET, "/user/all", [], $userJwt);
        $users = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/user/all", [], $adminJwt)["data"]["user"];
        self::assertContains("test-user", array_column($users, "username"));

        $user = static::getContainer()->get("doctrine")->getRepository(User::class)->findOneBy(["username" => "test-user"]);
        $this->assertStatus(Response::HTTP_FORBIDDEN, self::REQUEST_GET, "/user/admin-info/" . $user->getId(), [], $userJwt);
        $info = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/user/admin-info/" . $user->getId(), [], $adminJwt)["data"]["user"];
        self::assertNotEmpty($info["userTokens"]);
        self::assertNotEmpty($info["userTrackings"]);
    }

    /**
     * @throws JsonException
     */
    public function testSessionListAndRevoke(): void
    {
        $this->login(TRUE);
        $other = $this->login();
        $current = $this->login();
        $sessions = $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/user/all-token", [], $current["jwt"])["data"]["userToken"];
        self::assertGreaterThanOrEqual(2, count($sessions));
        self::assertArrayHasKey("ip", $sessions[0]);

        $adminToken = $this->findLastToken("test-admin", 0);
        $this->assertStatus(Response::HTTP_FORBIDDEN, self::REQUEST_DELETE, "/user/revoke-token/" . $adminToken->getId(), [], $current["jwt"]);
        $otherToken = $this->findLastToken("test-user", 1);
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_DELETE, "/user/revoke-token/" . $otherToken->getId(), [], $current["jwt"]);
        $this->assertStatus(Response::HTTP_UNAUTHORIZED, self::REQUEST_GET, "/user/basic-info", [], $other["jwt"]);
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_GET, "/user/basic-info", [], $current["jwt"]);
    }

    private function findLastToken(string $username, int $offset): UserToken
    {
        return static::getContainer()->get("doctrine")->getRepository(UserToken::class)
            ->createQueryBuilder("t")
            ->join("t.user", "u")
            ->where("u.username = :username")
            ->setParameter("username", $username)
            ->orderBy("t.id", "DESC")
            ->setFirstResult($offset)
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
    }

    /**
     * @throws JsonException
     */
    public function testCreateUser(): void
    {
        $data = ["username" => "test-" . bin2hex(random_bytes(4)), "password" => "password123", "confirmPassword" => "password123"];
        $this->assertStatus(Response::HTTP_FORBIDDEN, self::REQUEST_POST, "/user/create", $data, $this->getJwt());
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_POST, "/user/create", $data, $this->getJwt(TRUE));
        $this->assertStatus(Response::HTTP_OK, self::REQUEST_POST, "/user/login", ["username" => $data["username"], "password" => $data["password"]]);
    }
}
