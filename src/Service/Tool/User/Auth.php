<?php

namespace App\Service\Tool\User;

use App\Entity\User as UserEntity;
use App\Entity\UserToken as UserTokenEntity;
use App\Service\Tool\UserToken\ORM as UserTokenORMService;
use App\Service\Tool\UserTracking\Entity as UserTrackingEntityService;
use DateTime;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use JsonException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;
use Throwable;

/**
 * Short JWT (identified by its jti) and one-shot refresh token, both bound to a UserToken row:
 * the JWT is accepted only while its row exists, a refresh deletes the row and creates a new one.
 */
class Auth
{
    private const ACCESS_TOKEN_DURATION = "+15 minutes";
    private const REFRESH_TOKEN_DURATION = "+7 days";

    private ParameterBagInterface $param;
    private UserPasswordHasherInterface $userPasswordHasher;
    private UserTokenORMService $userTokenORMService;
    private UserTrackingEntityService $userTrackingEntityService;
    private array $checkedJwt = [];

    public function __construct(
        ParameterBagInterface $param,
        UserPasswordHasherInterface $userPasswordHasher,
        UserTokenORMService $userTokenORMService,
        UserTrackingEntityService $userTrackingEntityService
    )
    {
        $this->param = $param;
        $this->userPasswordHasher = $userPasswordHasher;
        $this->userTokenORMService = $userTokenORMService;
        $this->userTrackingEntityService = $userTrackingEntityService;
    }

    public function checkUserPasswordValid(UserEntity $user, string $password): bool
    {
        return $this->userPasswordHasher->isPasswordValid($user, $password);
    }

    /**
     * @return array{jwt: string, refreshToken: string, role: string}
     * @throws JsonException
     */
    public function loginAndGetInfo(UserEntity $user): array
    {
        $this->userTokenORMService->deleteExpired();
        return [...$this->_createTokens($user, Uuid::v7()), "role" => $this->getRoleFrontName($user)];
    }

    /**
     * One-shot: the row of the refresh token is deleted, which also revokes its JWT
     * @return array{user: UserEntity, jwt: string, refreshToken: string, role: string}|null
     * @throws JsonException
     */
    public function refresh(#[\SensitiveParameter] string $refreshToken): ?array
    {
        $userToken = $this->userTokenORMService->findValidByRefreshTokenHash($this->_hash($refreshToken));
        if ($userToken === NULL) {
            return NULL;
        }
        $user = $userToken->getUser();
        $sessionUuid = $userToken->getSessionUuid();
        if ($this->userTokenORMService->consume($userToken) === FALSE) {
            return NULL;
        }
        return [
            "user" => $user,
            ...$this->_createTokens($user, $sessionUuid),
            "role" => $this->getRoleFrontName($user),
        ];
    }

    /**
     * Signature and expiration checked by the JWT library, then the token row and its user in one query.
     * The result is kept for the request, the authenticator and the services check the same JWT.
     * @return array{user: UserEntity|null, userToken: UserTokenEntity|null}
     */
    public function checkJWT(string $jwt, bool $addUserToken = FALSE): array
    {
        if (isset($this->checkedJwt[$jwt]) === FALSE) {
            $this->checkedJwt = [$jwt => $this->_checkJWT($jwt)];
        }
        $response = $this->checkedJwt[$jwt];
        if ($addUserToken === FALSE) {
            $response["userToken"] = NULL;
        }
        return $response;
    }

    public function checkIsAdmin(UserEntity $user): bool
    {
        return in_array($this->param->get("ROLE_ADMIN_PLAIN_TEXT"), $user->getRoles(),  TRUE);
    }

    /**
     * @param array $roles
     * @return string
     */
    public function getMaxRole(array $roles): string
    {
        $roleOrder = $this->_getRoleOrder();
        $res = $this->param->get("ROLE_USER_PLAIN_TEXT");
        $currentRoleOrder = 0;
        foreach ($roles as $role) {
            if (isset($roleOrder[$role]) && $roleOrder[$role] > $currentRoleOrder) {
                $currentRoleOrder = $roleOrder[$role];
                $res = $role;
            }
        }
        return $res;
    }

    /**
     * @return array[string => int]
     */
    private function _getRoleOrder(): array
    {
        $admin = $this->param->get("ROLE_ADMIN_PLAIN_TEXT");
        $user = $this->param->get("ROLE_USER_PLAIN_TEXT");
        return [
            $user => 0,
            $admin => 1,
        ];
    }

    /**
     * @param UserEntity $user
     * @param string $plainPassword
     * @return string
     */
    private function _createPassword(UserEntity $user, #[\SensitiveParameter] string $plainPassword): string
    {
        return $this->userPasswordHasher->hashPassword($user, $plainPassword);
    }

    /**
     * @param UserEntity $user
     * @param string $plainPassword
     * @return UserEntity
     */
    public function editPassword(UserEntity $user, #[\SensitiveParameter] string $plainPassword): UserEntity
    {
        return $user->setPassword($this->_createPassword($user, $plainPassword));
    }

    public function logout(UserTokenEntity $userToken): void
    {
        $this->userTokenORMService->remove($userToken);
        $this->userTokenORMService->flush();
    }

    /**
     * After a password change, every other device has to log in again
     */
    public function revokeOtherSessions(UserEntity $user, ?UserTokenEntity $current): void
    {
        $this->userTokenORMService->deleteByUser($user, $current);
    }

    public function getRoleFrontName(UserEntity $user): string
    {
        $userMaxRole = $this->getMaxRole($user->getRoles());
        return $this->param->get($userMaxRole);
    }

    private function _checkJWT(string $jwt): array
    {
        $response = ["user" => NULL, "userToken" => NULL];
        try {
            $payload = (array)JWT::decode($jwt, new Key($this->param->get("JWT_SECRET"), $this->param->get("JWT_ALGO")));
        } catch (Throwable) {
            return $response;
        }
        if (empty($payload["jti"]) === TRUE || is_string($payload["jti"]) === FALSE) {
            return $response;
        }
        $userToken = $this->userTokenORMService->findActiveByJti($payload["jti"]);
        if ($userToken === NULL) {
            return $response;
        }
        return ["user" => $userToken->getUser(), "userToken" => $userToken];
    }

    /**
     * @return array{jwt: string, refreshToken: string}
     * @throws JsonException
     */
    private function _createTokens(UserEntity $user, Uuid $sessionUuid): array
    {
        $now = new DateTime();
        $accessExpiresAt = (clone $now)->modify(self::ACCESS_TOKEN_DURATION);
        $jti = bin2hex(random_bytes(32));
        $refreshToken = bin2hex(random_bytes(32));
        $userToken = (new UserTokenEntity())
            ->setUser($user)
            ->setSessionUuid($sessionUuid)
            ->setJti($jti)
            ->setRefreshTokenHash($this->_hash($refreshToken))
            ->setAccessExpiresAt($accessExpiresAt)
            ->setRefreshExpiresAt((clone $now)->modify(self::REFRESH_TOKEN_DURATION));
        $this->userTokenORMService->persist($userToken);
        $fingerprint = $this->userTrackingEntityService->getFingerprint();
        if ($this->userTokenORMService->findLastFingerprint($sessionUuid) !== $fingerprint) {
            $this->userTokenORMService->persist($this->userTrackingEntityService->createEntity($user, $sessionUuid, $fingerprint));
        }
        $this->userTokenORMService->flush();
        $jwt = JWT::encode([
            "jti" => $jti,
            "iat" => $now->getTimestamp(),
            "nbf" => $now->getTimestamp(),
            "exp" => $accessExpiresAt->getTimestamp(),
        ], $this->param->get("JWT_SECRET"), $this->param->get("JWT_ALGO"));
        return ["jwt" => $jwt, "refreshToken" => $refreshToken];
    }

    private function _hash(string $token): string
    {
        return hash("sha256", $token);
    }
}
