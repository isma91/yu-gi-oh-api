<?php

namespace App\Controller;

use App\Controller\Abstract\CustomAbstractController;
use App\Repository\CardRepository;
use App\Service\CardCollection as CardCollectionService;
use App\Service\Deck as DeckService;
use App\Service\Search as SearchService;
use Nelmio\ApiDocBundle\Annotation\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: "Search")]
#[Route("/search", name: "api_search")]
class SearchController extends CustomAbstractController
{
    private const CARD_PARAMETERS = [
        "text_OPT" => "string",
        "searchDescription_OPT" => "int",
        "includeRemoved_OPT" => "int",
        "category_OPT" => "explode_int",
        "subCategory_OPT" => "explode_int",
        "type_OPT" => "explode_int",
        "attribute_OPT" => "explode_int",
        "subType_OPT" => "explode_int",
        "subTypeAll_OPT" => "int",
        "archetype_OPT" => "explode_int",
        "archetypeAll_OPT" => "int",
        "linkArrow_OPT" => "explode_int",
        "linkArrowAll_OPT" => "int",
        "format_OPT" => "explode_int",
        "formatAll_OPT" => "int",
        "set_OPT" => "explode_int",
        "rarity_OPT" => "explode_int",
        "printLanguage_OPT" => "explode_string",
        "isEffect_OPT" => "int",
        "isPendulum_OPT" => "int",
        "isAtkUnknown_OPT" => "int",
        "isDefUnknown_OPT" => "int",
        "sort_OPT" => "string",
        "sortLanguage_OPT" => "string",
        "page_OPT" => "int",
        "limit_OPT" => "int",
    ];

    #[OA\Response(response: 200, description: "Values of every filter and bounds of the numeric and date fields")]
    #[Security(name: "Bearer")]
    #[Route("/filters", name: "_filters", methods: ["GET"])]
    public function getFilters(SearchService $searchService): JsonResponse
    {
        ["error" => $error, "errorDebug" => $errorDebug, "filters" => $filters] = $searchService->getFilters();
        if ($error !== "") {
            return $this->sendError($error, $errorDebug);
        }
        return $this->sendSuccess("Search filters", ["filters" => $filters]);
    }

    /**
     * Ids lists are comma separated, several values of a filter: any of them (or all with the "All" flag),
     * min/max for atk, def, level, rank, linkRating, pendulumScale (int) and tcgReleaseDate, ocgReleaseDate (Y-m-d),
     * sort like "atk:desc,name:asc", by relevance when there is a text and no sort
     */
    #[OA\Response(response: 200, description: "Cards found, total and pagination")]
    #[Security(name: "Bearer")]
    #[Route("/card", name: "_card", methods: ["POST"])]
    public function searchCard(Request $request, SearchService $searchService): JsonResponse
    {
        $waitedParameter = self::CARD_PARAMETERS;
        foreach (CardRepository::RANGE_FIELDS as $field) {
            $type = str_ends_with($field, "Date") ? "date_Y-m-d" : "int";
            $waitedParameter[$field . "Min_OPT"] = $type;
            $waitedParameter[$field . "Max_OPT"] = $type;
        }
        ["error" => $error, "parameter" => $parameter] = $this->checkRequestParameter($request, $waitedParameter, FALSE);
        if ($error === "" && in_array($parameter["sortLanguage"] ?? "en", ["en", "fr", NULL], TRUE) === FALSE) {
            $error = "Field 'sortLanguage' must be en or fr";
        }
        if ($error !== "") {
            return $this->sendError($error);
        }
        $response = $searchService->searchCard(array_filter($parameter, fn($value) => $value !== NULL));
        if ($response["error"] !== "") {
            return $this->sendError($response["error"], $response["errorDebug"]);
        }
        return $this->sendSuccess("Cards found", $this->getPage($response, "cards"));
    }

    /**
     * text is searched in the name and the code, sort on name, code, releaseDate, nbCard
     */
    #[OA\Response(response: 200, description: "Sets found, total and pagination")]
    #[Security(name: "Bearer")]
    #[Route("/set", name: "_set", methods: ["POST"])]
    public function searchSet(Request $request, SearchService $searchService): JsonResponse
    {
        ["error" => $error, "parameter" => $parameter] = $this->checkRequestParameter($request, [
            "text_OPT" => "string",
            "releaseDateMin_OPT" => "date_Y-m-d",
            "releaseDateMax_OPT" => "date_Y-m-d",
            "nbCardMin_OPT" => "int",
            "nbCardMax_OPT" => "int",
            "sort_OPT" => "string",
            "page_OPT" => "int",
            "limit_OPT" => "int",
        ], FALSE);
        if ($error !== "") {
            return $this->sendError($error);
        }
        $response = $searchService->searchSet(array_filter($parameter, fn($value) => $value !== NULL));
        if ($response["error"] !== "") {
            return $this->sendError($response["error"], $response["errorDebug"]);
        }
        return $this->sendSuccess("Sets found", $this->getPage($response, "sets"));
    }

    #[OA\Response(response: 200, description: "Decks of the current user")]
    #[Security(name: "Bearer")]
    #[Route("/deck-current-user", name: "_deck_current_user", methods: ["POST"])]
    public function searchDeckCurrentUser(Request $request, SearchService $searchService, DeckService $deckService): JsonResponse
    {
        return $this->searchCurrentUser($request, $searchService, DeckService::SORT_FIELDS, "decks",
            fn(string $jwt, ?string $text, array $sorts, int $page, int $limit) => $deckService->searchCurrentUser($jwt, $text, $sorts, $page, $limit));
    }

    #[OA\Response(response: 200, description: "Collections of the current user")]
    #[Security(name: "Bearer")]
    #[Route("/card-collection-current-user", name: "_card_collection_current_user", methods: ["POST"])]
    public function searchCardCollectionCurrentUser(Request $request, SearchService $searchService, CardCollectionService $cardCollectionService): JsonResponse
    {
        return $this->searchCurrentUser($request, $searchService, CardCollectionService::SORT_FIELDS, "cardCollections",
            fn(string $jwt, ?string $text, array $sorts, int $page, int $limit) => $cardCollectionService->searchCurrentUser($jwt, $text, $sorts, $page, $limit));
    }

    /**
     * text is searched in the name, sort on name, createdAt, updatedAt
     */
    private function searchCurrentUser(Request $request, SearchService $searchService, array $sortFields, string $field, callable $search): JsonResponse
    {
        ["error" => $error, "parameter" => $parameter, "jwt" => $jwt] = $this->checkRequestParameter($request, [
            "text_OPT" => "string",
            "sort_OPT" => "string",
            "page_OPT" => "int",
            "limit_OPT" => "int",
        ]);
        [$sorts, $sortError] = $searchService->parseSort($parameter["sort"] ?? NULL, $sortFields);
        $error = $error !== "" ? $error : ($sortError ?? "");
        if ($error !== "") {
            return $this->sendError($error);
        }
        [$page, $limit] = $searchService->getPagination(array_filter($parameter, fn($value) => $value !== NULL));
        $result = $search($jwt, $parameter["text"] ?? NULL, $sorts, $page, $limit);
        if ($result["error"] !== "") {
            return $this->sendError($result["error"], $result["errorDebug"]);
        }
        return $this->sendSuccess("Found", [$field => $result[$field], "total" => $result["total"], "page" => $page, "limit" => $limit]);
    }

    private function getPage(array $response, string $field): array
    {
        return [
            $field => $response[$field],
            "total" => $response["total"],
            "page" => $response["page"],
            "limit" => $response["limit"],
        ];
    }
}
