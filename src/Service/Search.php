<?php

namespace App\Service;

use App\Entity\Archetype;
use App\Entity\CardAttribute;
use App\Entity\Category;
use App\Entity\Format;
use App\Entity\LinkArrow;
use App\Entity\Rarity;
use App\Entity\SubType;
use App\Entity\Type;
use App\Repository\CardPrintRepository;
use App\Repository\CardRepository;
use App\Service\Tool\Card\ORM as CardORMService;
use App\Service\Tool\Set\ORM as SetORMService;
use Doctrine\ORM\EntityManagerInterface;
use Exception;

class Search
{
    public const DEFAULT_LIMIT = 30;
    public const MAX_LIMIT = 100;
    private const SET_SORT_FIELDS = ["name", "code", "releaseDate", "nbCard"];

    public function __construct(
        private readonly CustomGeneric $customGenericService,
        private readonly CardORMService $cardORMService,
        private readonly SetORMService $setORMService,
        private readonly CardPrintRepository $cardPrintRepository,
        private readonly EntityManagerInterface $em
    )
    {
    }

    /**
     * Every value a card can be filtered on, and the bounds of the numeric and date fields
     * @return array{error: string, errorDebug: string, filters: array}
     */
    public function getFilters(): array
    {
        $response = [...$this->customGenericService->getEmptyReturnResponse(), "filters" => []];
        try {
            $lists = [
                "category" => [Category::class, "slugNameEn", ["category_list"]],
                "type" => [Type::class, "slugNameEn", ["type_list"]],
                "subType" => [SubType::class, "slugNameEn", ["sub_type_list"]],
                "attribute" => [CardAttribute::class, "slugNameEn", ["card_attribute_list"]],
                "linkArrow" => [LinkArrow::class, "slugNameEn", ["link_arrow_list"]],
                "archetype" => [Archetype::class, "slugName", ["archetype_list"]],
                "format" => [Format::class, "slugName", ["format_list"]],
                "rarity" => [Rarity::class, "slugName", ["rarity_list"]],
            ];
            foreach ($lists as $name => [$className, $orderField, $groups]) {
                $entities = $this->em->getRepository($className)->findBy([], [$orderField => "ASC"]);
                $response["filters"][$name] = $this->customGenericService->getInfoSerialize($entities, $groups);
            }
            $response["filters"]["set"] = $this->setORMService->findAllForFilter();
            $response["filters"]["printLanguage"] = $this->cardPrintRepository->findLanguages();
            $response["filters"]["bounds"] = $this->cardORMService->findSearchBounds();
            $response["filters"]["sort"] = CardRepository::SORT_FIELDS;
        } catch (Exception $e) {
            $this->customGenericService->addExceptionLog($e);
            $response["errorDebug"] = sprintf('Exception : %s', $e->getMessage());
            $response["error"] = "Error while getting the search filters.";
        }
        return $response;
    }

    /**
     * @return array{error: string, errorDebug: string, cards: array, total: int, page: int, limit: int}
     */
    public function searchCard(array $parameter): array
    {
        $response = [...$this->customGenericService->getEmptyReturnResponse(), "cards" => [], "total" => 0];
        try {
            [$sorts, $error] = $this->parseSort($parameter["sort"] ?? NULL, CardRepository::SORT_FIELDS);
            [$page, $limit] = $this->getPagination($parameter);
            $response = [...$response, "page" => $page, "limit" => $limit];
            if ($error !== NULL) {
                $response["error"] = $error;
                return $response;
            }
            $filter = $parameter;
            $filter["text"] = empty($parameter["text"]) === TRUE ? NULL : $this->customGenericService->slugify($parameter["text"]);
            ["cards" => $cards, "total" => $total] = $this->cardORMService->search($filter, $sorts, $page, $limit);
            $response["cards"] = $this->customGenericService->getInfoSerialize($cards, ["search_card"]);
            $response["total"] = $total;
        } catch (Exception $e) {
            $this->customGenericService->addExceptionLog($e);
            $response["errorDebug"] = sprintf('Exception : %s', $e->getMessage());
            $response["error"] = "Error while searching cards.";
        }
        return $response;
    }

    /**
     * @return array{error: string, errorDebug: string, sets: array, total: int, page: int, limit: int}
     */
    public function searchSet(array $parameter): array
    {
        $response = [...$this->customGenericService->getEmptyReturnResponse(), "sets" => [], "total" => 0];
        try {
            [$sorts, $error] = $this->parseSort($parameter["sort"] ?? NULL, self::SET_SORT_FIELDS);
            [$page, $limit] = $this->getPagination($parameter);
            $response = [...$response, "page" => $page, "limit" => $limit];
            if ($error !== NULL) {
                $response["error"] = $error;
                return $response;
            }
            $filter = $parameter;
            $filter["code"] = empty($parameter["text"]) === TRUE ? NULL : strtoupper(trim($parameter["text"]));
            $filter["text"] = empty($parameter["text"]) === TRUE ? NULL : $this->customGenericService->slugify($parameter["text"]);
            ["sets" => $sets, "total" => $total] = $this->setORMService->search($filter, $sorts, $page, $limit);
            $response["sets"] = $this->customGenericService->getInfoSerialize($sets, ["set_search"]);
            $response["total"] = $total;
        } catch (Exception $e) {
            $this->customGenericService->addExceptionLog($e);
            $response["errorDebug"] = sprintf('Exception : %s', $e->getMessage());
            $response["error"] = "Error while searching sets.";
        }
        return $response;
    }

    /**
     * "atk:desc,name" -> [["field" => "atk", "direction" => "DESC"], ["field" => "name", "direction" => "ASC"]]
     * @return array{0: array, 1: string|null} sorts and error
     */
    public function parseSort(?string $sort, array $allowedFields): array
    {
        $sorts = [];
        foreach (array_filter(array_map("trim", explode(",", (string)$sort))) as $item) {
            [$field, $direction] = array_pad(explode(":", $item, 2), 2, "asc");
            $direction = strtoupper($direction);
            if (in_array($field, $allowedFields, TRUE) === FALSE || in_array($direction, ["ASC", "DESC"], TRUE) === FALSE) {
                return [[], sprintf("Sort '%s' not allowed, fields: %s, direction: asc or desc", $item, implode(", ", $allowedFields))];
            }
            $sorts[] = ["field" => $field, "direction" => $direction];
        }
        return [$sorts, NULL];
    }

    /**
     * @return array{0: int, 1: int}
     */
    public function getPagination(array $parameter): array
    {
        $page = max(1, (int)($parameter["page"] ?? 1));
        $limit = min(self::MAX_LIMIT, max(1, (int)($parameter["limit"] ?? self::DEFAULT_LIMIT)));
        return [$page, $limit];
    }
}
