<?php

namespace App\Controller;

use App\Controller\Abstract\CustomAbstractController;
use App\Service\CardCollection as CardCollectionService;
use Nelmio\ApiDocBundle\Annotation\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/**
 * cards[i][card] = card uuid, cards[i][print] = print id, cards[i][quantity], cards[i][condition], cards[i][edition]
 */
#[OA\Tag(name: "Card Collection")]
#[Route("/card-collection", name: "api_card_collection")]
class CardCollectionController extends CustomAbstractController
{
    private const PARAMETERS = [
        "name" => "string",
        "description_OPT" => "string",
        "isPublic_OPT" => "boolean",
        "picture_OPT" => "string",
        "cards_OPT" => "array",
    ];

    #[OA\Response(response: 200, description: "Collection with its cards")]
    #[Security(name: "Bearer")]
    #[Route("/create", name: "_create", methods: ["POST"])]
    public function create(Request $request, CardCollectionService $cardCollectionService): JsonResponse
    {
        ["error" => $error, "parameter" => $parameter, "jwt" => $jwt] = $this->checkRequestParameter($request, self::PARAMETERS);
        if ($error !== "") {
            return $this->sendError($error);
        }
        return $this->sendResult($cardCollectionService->create($jwt, $parameter), "Collection created", "cardCollection");
    }

    #[OA\Response(response: 200, description: "Collection with its cards")]
    #[Security(name: "Bearer")]
    #[Route("/info/{uuid}", name: "_info", requirements: ["uuid" => Requirement::UUID_V7], methods: ["GET"])]
    public function getInfo(Request $request, string $uuid, CardCollectionService $cardCollectionService): JsonResponse
    {
        return $this->sendResult($cardCollectionService->getInfo($this->getJwt($request), $uuid), "Collection info", "cardCollection");
    }

    #[OA\Response(response: 200, description: "Collection replaced by the parameters")]
    #[Security(name: "Bearer")]
    #[Route("/edit/{uuid}", name: "_edit", requirements: ["uuid" => Requirement::UUID_V7], methods: ["POST"])]
    public function edit(Request $request, string $uuid, CardCollectionService $cardCollectionService): JsonResponse
    {
        ["error" => $error, "parameter" => $parameter, "jwt" => $jwt] = $this->checkRequestParameter($request, self::PARAMETERS);
        if ($error !== "") {
            return $this->sendError($error);
        }
        return $this->sendResult($cardCollectionService->edit($jwt, $uuid, $parameter), "Collection edited", "cardCollection");
    }

    #[OA\Response(response: 200, description: "Collection deleted")]
    #[Security(name: "Bearer")]
    #[Route("/delete/{uuid}", name: "_delete", requirements: ["uuid" => Requirement::UUID_V7], methods: ["DELETE"])]
    public function delete(Request $request, string $uuid, CardCollectionService $cardCollectionService): JsonResponse
    {
        return $this->sendResult($cardCollectionService->delete($this->getJwt($request), $uuid), "Collection deleted");
    }
}
