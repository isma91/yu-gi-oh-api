<?php

namespace App\Tests\Service;

use App\Service\User;
use Doctrine\ORM\EntityNotFoundException;

class UserServiceTest extends AbstractTestService
{
    private User $service;

    public function setUp(): void
    {
        $this->service = self::getService(User::class);
        parent::setUp();
    }

    public function testUserLoginWithBadCredential(): void
    {
        $userCredential = self::$userCredentialByRoleArray["user"];
        $userCredential["username"] .= "testtest";
        [
            "error" => $error,
        ] = $this->service->login($userCredential);
        $this->assertNotEmpty($error);
    }

    public function testUserLoginWithGoodCredential(): void
    {
        $userCredential = self::$userCredentialByRoleArray["user"];
        [
            "error" => $error,
            "user" => $userInfo
        ] = $this->service->login($userCredential);
        $this->assertEmpty($error);
        $this->assertSame($userInfo["username"], $userCredential["username"]);
    }

    public function testUserRefreshLoginWithBadRefreshToken(): void
    {
        [
            "error" => $error,
            "user" => $userInfo
        ] = $this->service->refreshLogin(str_repeat("a", 64));
        $this->assertNotEmpty($error);
        $this->assertEmpty($userInfo);
    }

    public function testUserRefreshLoginIsOneShot(): void
    {
        $credential = self::$userCredentialByRoleArray["user"];
        ["user" => $login] = $this->service->login($credential);
        ["error" => $error, "user" => $userInfo] = $this->service->refreshLogin($login["refreshToken"]);
        $this->assertEmpty($error);
        $this->assertSame($credential["username"], $userInfo["username"]);
        $this->assertNotSame($login["jwt"], $userInfo["jwt"]);
        ["error" => $error] = $this->service->refreshLogin($login["refreshToken"]);
        $this->assertNotEmpty($error);
    }

    /**
     * @return void
     * @throws EntityNotFoundException
     */
    public function testUserLogout(): void
    {
        $jwt = self::getJWT();
        [
            "error" => $error,
        ] = $this->service->logout($jwt);
        $this->assertEmpty($error);
    }
}
