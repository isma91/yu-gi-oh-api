<?php

namespace App\Security;

use App\Service\Tool\User\Auth as UserAuthService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class JWTAuthenticator extends AbstractAuthenticator
{
    private const ROUTES_WITHOUT_JWT = ["/user/login", "/user/refresh-login"];

    private UserAuthService $userAuthService;

    public function __construct(
        UserAuthService $userAuthService
    )
    {
        $this->userAuthService = $userAuthService;
    }

    /**
     * Called on every request to decide if this authenticator should be
     * used for the request. Returning `false` will cause this authenticator
     * to be skipped.
     * @param Request $request
     * @return bool
     */
    public function supports(Request $request): bool
    {
        return $request->headers->has('Authorization')
            && in_array($request->getPathInfo(), self::ROUTES_WITHOUT_JWT, TRUE) === FALSE;
    }

    /**
     * @param Request $request
     * @param TokenInterface $token
     * @param string $firewallName
     * @return Response|null
     */
    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token,
        string $firewallName
    ): ?Response
    {
        // on success, let the request continue
        return null;
    }

    /**
     * @param Request $request
     * @param AuthenticationException $exception
     * @return JsonResponse
     */
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        return new JsonResponse(["error" => $exception->getMessageKey()], Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Called when authentication is needed, but it's not sent
     * @param Request $request
     * @param AuthenticationException|null $authException
     * @return JsonResponse
     */
    public function start(Request $request, AuthenticationException $authException = NULL): JsonResponse
    {
        return new JsonResponse(
            [
                "error" => "An authentication is mandatory."
            ],
            Response::HTTP_UNAUTHORIZED
        );
    }

    /**
     * @param Request $request
     * @return Passport
     */
    /**
     * The client only gets a generic message, a JWT can be invalid for many reasons we do not want to tell
     */
    public function authenticate(Request $request): Passport
    {
        $jwt = str_replace('Bearer ', '', (string)$request->headers->get('Authorization'));
        ["user" => $userEntity] = $this->userAuthService->checkJWT($jwt);
        if ($userEntity === NULL) {
            throw new CustomUserMessageAuthenticationException("Invalid or expired token.");
        }
        return new SelfValidatingPassport(new UserBadge($userEntity->getUserIdentifier(), fn(): UserInterface => $userEntity));
    }
}