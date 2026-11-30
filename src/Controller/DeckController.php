<?php

namespace App\Controller;

use App\Controller\Abstract\CustomAbstractController;
use App\Service\Deck as DeckService;
use Nelmio\ApiDocBundle\Annotation\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/**
 * cards[i][card] = card uuid, cards[i][zone] = main-deck|extra-deck|side-deck, cards[i][quantity], cards[i][picture] = picture uuid
 */
#[OA\Tag(name: "Deck")]
#[Route("/deck", name: "api_deck")]
class DeckController extends CustomAbstractController
{
    private const PARAMETERS = [
        "name" => "string",
        "description_OPT" => "string",
        "isPublic_OPT" => "boolean",
        "picture_OPT" => "string",
        "cards_OPT" => "array",
    ];

    #[OA\Response(response: 200, description: "Deck with its cards and its validation errors")]
    #[Security(name: "Bearer")]
    #[Route("/create", name: "_create", methods: ["POST"])]
    public function create(Request $request, DeckService $deckService): JsonResponse
    {
        ["error" => $error, "parameter" => $parameter, "jwt" => $jwt] = $this->checkRequestParameter($request, self::PARAMETERS);
        if ($error !== "") {
            return $this->sendError($error);
        }
        return $this->sendResult($deckService->create($jwt, $parameter), "Deck created", "deck");
    }

    #[OA\Response(response: 200, description: "Deck with its cards and its validation errors")]
    #[Security(name: "Bearer")]
    #[Route("/info/{uuid}", name: "_info", requirements: ["uuid" => Requirement::UUID_V7], methods: ["GET"])]
    public function getInfo(Request $request, string $uuid, DeckService $deckService): JsonResponse
    {
        return $this->sendResult($deckService->getInfo($this->getJwt($request), $uuid), "Deck info", "deck");
    }

    #[OA\Response(response: 200, description: "Deck replaced by the parameters")]
    #[Security(name: "Bearer")]
    #[Route("/edit/{uuid}", name: "_edit", requirements: ["uuid" => Requirement::UUID_V7], methods: ["POST"])]
    public function edit(Request $request, string $uuid, DeckService $deckService): JsonResponse
    {
        ["error" => $error, "parameter" => $parameter, "jwt" => $jwt] = $this->checkRequestParameter($request, self::PARAMETERS);
        if ($error !== "") {
            return $this->sendError($error);
        }
        return $this->sendResult($deckService->edit($jwt, $uuid, $parameter), "Deck edited", "deck");
    }

    #[OA\Response(response: 200, description: "Deck deleted")]
    #[Security(name: "Bearer")]
    #[Route("/delete/{uuid}", name: "_delete", requirements: ["uuid" => Requirement::UUID_V7], methods: ["DELETE"])]
    public function delete(Request $request, string $uuid, DeckService $deckService): JsonResponse
    {
        return $this->sendResult($deckService->delete($this->getJwt($request), $uuid), "Deck deleted");
    }
}
