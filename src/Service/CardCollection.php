<?php

namespace App\Service;

use App\Entity\CardCollection as CardCollectionEntity;
use App\Entity\CardCollectionItem;
use App\Repository\CardPictureRepository;
use App\Repository\CardRepository;
use App\Repository\CardCollectionRepository;
use App\Repository\CardPrintRepository;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cards owned by the user, by print when it is known, with quantity, condition and edition
 */
class CardCollection
{
    public const SORT_FIELDS = ["name", "createdAt", "updatedAt"];
    private const MAX_QUANTITY = 9999;

    public function __construct(
        private readonly CustomGeneric $customGenericService,
        private readonly EntityManagerInterface $em,
        private readonly CardCollectionRepository $cardCollectionRepository,
        private readonly CardRepository $cardRepository,
        private readonly CardPictureRepository $cardPictureRepository,
        private readonly CardPrintRepository $cardPrintRepository
    )
    {
    }

    /**
     * Visible by its owner, an admin, or anyone when public
     */
    public function getInfo(string $jwt, string $uuid): array
    {
        return $this->run("Error while getting the collection.", function () use ($jwt, $uuid) {
            $user = $this->customGenericService->customGenericCheckJwt($jwt);
            $cardCollection = $this->cardCollectionRepository->findInfo($uuid);
            $isAllowed = $cardCollection !== NULL && ($cardCollection->isPublic() === TRUE || $cardCollection->getUser() === $user
                || $this->customGenericService->checkIfUserIsAdmin($user) === TRUE);
            if ($isAllowed === FALSE) {
                return $this->notFound();
            }
            return ["cardCollection" => $this->serialize($cardCollection)];
        });
    }

    public function create(string $jwt, array $parameter): array
    {
        return $this->run("Error while creating the collection.", function () use ($jwt, $parameter) {
            $cardCollection = (new CardCollectionEntity())->setUser($this->customGenericService->customGenericCheckJwt($jwt));
            $error = $this->applyParameters($cardCollection, $parameter);
            if ($error !== NULL) {
                return ["error" => $error];
            }
            $this->em->persist($cardCollection);
            $this->em->flush();
            return ["cardCollection" => $this->serialize($this->cardCollectionRepository->findInfo($cardCollection->getUuid()->toRfc4122()))];
        });
    }

    /**
     * The whole collection is replaced by the parameters
     */
    public function edit(string $jwt, string $uuid, array $parameter): array
    {
        return $this->run("Error while editing the collection.", function () use ($jwt, $uuid, $parameter) {
            $cardCollection = $this->findOwned($jwt, $uuid);
            if ($cardCollection === NULL) {
                return $this->notFound();
            }
            $error = $this->applyParameters($cardCollection, $parameter);
            if ($error !== NULL) {
                return ["error" => $error];
            }
            $this->em->flush();
            $this->em->clear();
            return ["cardCollection" => $this->serialize($this->cardCollectionRepository->findInfo($uuid))];
        });
    }

    public function delete(string $jwt, string $uuid): array
    {
        return $this->run("Error while deleting the collection.", function () use ($jwt, $uuid) {
            $cardCollection = $this->findOwned($jwt, $uuid);
            if ($cardCollection === NULL) {
                return $this->notFound();
            }
            $this->em->remove($cardCollection);
            $this->em->flush();
            return [];
        });
    }

    public function searchCurrentUser(string $jwt, ?string $text, array $sorts, int $page, int $limit): array
    {
        return $this->run("Error while searching your collections.", function () use ($jwt, $text, $sorts, $page, $limit) {
            $user = $this->customGenericService->customGenericCheckJwt($jwt);
            $slug = empty($text) === TRUE ? NULL : $this->customGenericService->slugify($text);
            ["items" => $cardCollections, "total" => $total] = $this->cardCollectionRepository->searchByUser($user, $slug, $sorts, $page, $limit);
            $nbCards = $this->cardCollectionRepository->countCards(array_map(fn(CardCollectionEntity $cardCollection) => $cardCollection->getId(), $cardCollections));
            $serialized = $this->customGenericService->getInfoSerialize($cardCollections, ["card_collection_list"]);
            foreach ($cardCollections as $index => $cardCollection) {
                $serialized[$index]["nbCard"] = $nbCards[$cardCollection->getId()] ?? 0;
            }
            return ["cardCollections" => $serialized, "total" => $total];
        });
    }

    /**
     * @return string|null error when a card, a print, a condition or an edition is not valid
     */
    private function applyParameters(CardCollectionEntity $cardCollection, array $parameter): ?string
    {
        $cover = NULL;
        if (empty($parameter["picture"]) === FALSE) {
            $cover = $this->cardPictureRepository->findByUuids([$parameter["picture"]])[$parameter["picture"]] ?? NULL;
            if ($cover === NULL) {
                return "Picture of the collection not found.";
            }
        }
        $items = $parameter["cards"] ?? [];
        $cards = $this->cardRepository->findByUuids(array_column($items, "card"));
        $printIds = array_filter(array_column($items, "print"), fn($id) => ctype_digit((string)$id));
        $prints = [];
        foreach ($printIds === [] ? [] : $this->cardPrintRepository->findBy(["id" => array_map("intval", $printIds)]) as $print) {
            $prints[$print->getId()] = $print;
        }
        $wanted = [];
        foreach ($items as $index => $item) {
            $card = is_array($item) === TRUE ? ($cards[$item["card"] ?? ""] ?? NULL) : NULL;
            if ($card === NULL) {
                return sprintf("Card %d not found.", $index);
            }
            $print = NULL;
            if (empty($item["print"]) === FALSE) {
                $print = $prints[(int)$item["print"]] ?? NULL;
                if ($print === NULL || $print->getCard() !== $card) {
                    return sprintf("Card %d: print not found for this card.", $index);
                }
            }
            $quantity = filter_var($item["quantity"] ?? 1, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => self::MAX_QUANTITY]]);
            if ($quantity === FALSE) {
                return sprintf("Card %d: quantity must be between 1 and %d.", $index, self::MAX_QUANTITY);
            }
            $condition = empty($item["condition"]) === TRUE ? NULL : $item["condition"];
            if ($condition !== NULL && in_array($condition, CardCollectionItem::CONDITIONS, TRUE) === FALSE) {
                return sprintf("Card %d: condition must be one of %s.", $index, implode(", ", CardCollectionItem::CONDITIONS));
            }
            $edition = empty($item["edition"]) === TRUE ? NULL : $item["edition"];
            if ($edition !== NULL && in_array($edition, CardCollectionItem::EDITIONS, TRUE) === FALSE) {
                return sprintf("Card %d: edition must be one of %s.", $index, implode(", ", CardCollectionItem::EDITIONS));
            }
            $key = implode("|", [$card->getId(), $print?->getId(), $condition, $edition]);
            $wanted[$key] = [
                "card" => $card,
                "print" => $print,
                "condition" => $condition,
                "edition" => $edition,
                "quantity" => ($wanted[$key]["quantity"] ?? 0) + $quantity,
            ];
        }
        $cardCollection->setName(trim($parameter["name"]))
            ->setSlugName($this->customGenericService->slugify($parameter["name"]))
            ->setDescription(empty($parameter["description"]) === TRUE ? NULL : trim($parameter["description"]))
            ->setIsPublic($parameter["isPublic"] ?? FALSE)
            ->setPicture($cover);
        foreach ($cardCollection->getItems()->toArray() as $current) {
            $key = implode("|", [$current->getCard()->getId(), $current->getPrint()?->getId(), $current->getCondition(), $current->getEdition()]);
            if (isset($wanted[$key]) === FALSE) {
                $cardCollection->removeItem($current);
                continue;
            }
            $current->setQuantity($wanted[$key]["quantity"]);
            unset($wanted[$key]);
        }
        foreach ($wanted as $item) {
            $cardCollection->addItem((new CardCollectionItem())
                ->setCard($item["card"])
                ->setPrint($item["print"])
                ->setCondition($item["condition"])
                ->setEdition($item["edition"])
                ->setQuantity($item["quantity"]));
        }
        return NULL;
    }

    private function findOwned(string $jwt, string $uuid): ?CardCollectionEntity
    {
        $user = $this->customGenericService->customGenericCheckJwt($jwt);
        $cardCollection = $this->cardCollectionRepository->findInfo($uuid);
        return $cardCollection !== NULL && $cardCollection->getUser() === $user ? $cardCollection : NULL;
    }

    private function serialize(CardCollectionEntity $cardCollection): array
    {
        return $this->customGenericService->getInfoSerialize([$cardCollection], ["card_collection_info", "search_card"])[0];
    }

    private function notFound(): array
    {
        return ["error" => "Collection not found.", "httpCode" => Response::HTTP_NOT_FOUND];
    }

    /**
     * Same response shape for every action: error, errorDebug, httpCode and the data of the action
     */
    private function run(string $errorMessage, callable $action): array
    {
        $response = [...$this->customGenericService->getEmptyReturnResponse(), "httpCode" => Response::HTTP_BAD_REQUEST];
        try {
            $response = [...$response, ...$action()];
        } catch (Exception $e) {
            $this->customGenericService->addExceptionLog($e);
            $response["errorDebug"] = sprintf('Exception : %s', $e->getMessage());
            $response["error"] = $errorMessage;
        }
        return $response;
    }
}
