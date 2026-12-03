<?php

namespace App\Service;

use App\Entity\Deck as DeckEntity;
use App\Entity\DeckCard;
use App\Repository\CardPictureRepository;
use App\Repository\CardRepository;
use App\Repository\DeckRepository;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * A deck is saved even when it breaks the rules, the errors are returned with it for the front to display
 */
class Deck
{
    public const SORT_FIELDS = ["name", "createdAt", "updatedAt"];
    private const MAX_QUANTITY = 60;

    private array $zones;

    public function __construct(
        private readonly CustomGeneric $customGenericService,
        private readonly EntityManagerInterface $em,
        private readonly DeckRepository $deckRepository,
        private readonly CardRepository $cardRepository,
        private readonly CardPictureRepository $cardPictureRepository,
        private readonly ParameterBagInterface $param
    )
    {
        $this->zones = [
            $this->param->get("MAIN_DECK_NAME"),
            $this->param->get("EXTRA_DECK_NAME"),
            $this->param->get("SIDE_DECK_NAME"),
        ];
    }

    /**
     * Visible by its owner, an admin, or anyone when public
     */
    public function getInfo(string $jwt, string $uuid): array
    {
        return $this->run("Error while getting the deck.", function () use ($jwt, $uuid) {
            $user = $this->customGenericService->customGenericCheckJwt($jwt);
            $deck = $this->deckRepository->findInfo($uuid);
            $isAllowed = $deck !== NULL && ($deck->isPublic() === TRUE || $deck->getUser() === $user
                || $this->customGenericService->checkIfUserIsAdmin($user) === TRUE);
            if ($isAllowed === FALSE) {
                return $this->notFound();
            }
            return ["deck" => $this->serialize($deck)];
        });
    }

    public function create(string $jwt, array $parameter): array
    {
        return $this->run("Error while creating the deck.", function () use ($jwt, $parameter) {
            $deck = (new DeckEntity())->setUser($this->customGenericService->customGenericCheckJwt($jwt));
            $error = $this->applyParameters($deck, $parameter);
            if ($error !== NULL) {
                return ["error" => $error];
            }
            $this->em->persist($deck);
            $this->em->flush();
            return ["deck" => $this->serialize($this->deckRepository->findInfo($deck->getUuid()->toRfc4122()))];
        });
    }

    /**
     * The whole deck is replaced by the parameters
     */
    public function edit(string $jwt, string $uuid, array $parameter): array
    {
        return $this->run("Error while editing the deck.", function () use ($jwt, $uuid, $parameter) {
            $deck = $this->findOwned($jwt, $uuid);
            if ($deck === NULL) {
                return $this->notFound();
            }
            $error = $this->applyParameters($deck, $parameter);
            if ($error !== NULL) {
                return ["error" => $error];
            }
            $this->em->flush();
            $this->em->clear();
            return ["deck" => $this->serialize($this->deckRepository->findInfo($uuid))];
        });
    }

    public function delete(string $jwt, string $uuid): array
    {
        return $this->run("Error while deleting the deck.", function () use ($jwt, $uuid) {
            $deck = $this->findOwned($jwt, $uuid);
            if ($deck === NULL) {
                return $this->notFound();
            }
            $this->em->remove($deck);
            $this->em->flush();
            return [];
        });
    }

    public function searchCurrentUser(string $jwt, ?string $text, array $sorts, int $page, int $limit): array
    {
        return $this->run("Error while searching your decks.", function () use ($jwt, $text, $sorts, $page, $limit) {
            $user = $this->customGenericService->customGenericCheckJwt($jwt);
            $slug = empty($text) === TRUE ? NULL : $this->customGenericService->slugify($text);
            ["items" => $decks, "total" => $total] = $this->deckRepository->searchByUser($user, $slug, $sorts, $page, $limit);
            $nbCards = $this->deckRepository->countCards(array_map(fn(DeckEntity $deck) => $deck->getId(), $decks));
            $serialized = $this->customGenericService->getInfoSerialize($decks, ["deck_list"]);
            foreach ($decks as $index => $deck) {
                $serialized[$index]["nbCard"] = $nbCards[$deck->getId()] ?? 0;
            }
            return ["decks" => $serialized, "total" => $total];
        });
    }

    /**
     * Only the size of each zone and the copies of a card for now
     * @return array{isValid: bool, errors: array<array{code: string}>}
     */
    public function getValidation(DeckEntity $deck): array
    {
        [$main, $extra, $side] = $this->zones;
        $countByZone = array_fill_keys($this->zones, 0);
        $copies = [];
        foreach ($deck->getDeckCards() as $deckCard) {
            $countByZone[$deckCard->getZone()] += $deckCard->getQuantity();
            $uuid = $deckCard->getCard()->getUuid()->toRfc4122();
            $copies[$uuid] = ($copies[$uuid] ?? 0) + $deckCard->getQuantity();
        }
        $errors = [];
        $limits = [
            [$main, "MAIN_DECK_TOO_SMALL", (int)$this->param->get("NB_MIN_CARD_MAIN_DECK"), "min"],
            [$main, "MAIN_DECK_TOO_BIG", (int)$this->param->get("NB_MAX_CARD_MAIN_DECK"), "max"],
            [$extra, "EXTRA_DECK_TOO_BIG", (int)$this->param->get("NB_MAX_CARD_EXTRA_DECK"), "max"],
            [$side, "SIDE_DECK_TOO_BIG", (int)$this->param->get("NB_MAX_CARD_SIDE_DECK"), "max"],
        ];
        foreach ($limits as [$zone, $code, $limit, $type]) {
            $count = $countByZone[$zone];
            if (($type === "min" && $count < $limit) || ($type === "max" && $count > $limit)) {
                $errors[] = ["code" => $code, "count" => $count, $type => $limit];
            }
        }
        $maxCopies = (int)$this->param->get("NB_MAX_SAME_CARD_DECK");
        foreach ($copies as $uuid => $count) {
            if ($count > $maxCopies) {
                $errors[] = ["code" => "TOO_MANY_COPIES", "card" => $uuid, "count" => $count, "max" => $maxCopies];
            }
        }
        return ["isValid" => empty($errors), "errors" => $errors];
    }

    /**
     * @return string|null error when a card, a zone or a picture is not valid
     */
    private function applyParameters(DeckEntity $deck, array $parameter): ?string
    {
        $pictureUuids = array_filter([$parameter["picture"] ?? NULL, ...array_column($parameter["cards"] ?? [], "picture")]);
        $pictures = $this->cardPictureRepository->findByUuids($pictureUuids);
        $cover = NULL;
        if (empty($parameter["picture"]) === FALSE) {
            $cover = $pictures[$parameter["picture"]] ?? NULL;
            if ($cover === NULL) {
                return "Picture of the deck not found.";
            }
        }
        $cards = $this->cardRepository->findByUuids(array_column($parameter["cards"] ?? [], "card"));
        $wanted = [];
        foreach ($parameter["cards"] ?? [] as $index => $item) {
            $card = is_array($item) === TRUE ? ($cards[$item["card"] ?? ""] ?? NULL) : NULL;
            if ($card === NULL) {
                return sprintf("Card %d not found.", $index);
            }
            $zone = $item["zone"] ?? "";
            if (in_array($zone, $this->zones, TRUE) === FALSE) {
                return sprintf("Card %d: zone must be one of %s.", $index, implode(", ", $this->zones));
            }
            $quantity = filter_var($item["quantity"] ?? 1, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => self::MAX_QUANTITY]]);
            if ($quantity === FALSE) {
                return sprintf("Card %d: quantity must be between 1 and %d.", $index, self::MAX_QUANTITY);
            }
            $picture = NULL;
            if (empty($item["picture"]) === FALSE) {
                $picture = $pictures[$item["picture"]] ?? NULL;
                if ($picture === NULL || $picture->getCard() !== $card) {
                    return sprintf("Card %d: picture not found for this card.", $index);
                }
            }
            $key = $card->getId() . "|" . $zone;
            $wanted[$key] = [
                "card" => $card,
                "zone" => $zone,
                "quantity" => ($wanted[$key]["quantity"] ?? 0) + $quantity,
                "picture" => $picture ?? $wanted[$key]["picture"] ?? NULL,
            ];
        }
        $deck->setName(trim($parameter["name"]))
            ->setSlugName($this->customGenericService->slugify($parameter["name"]))
            ->setDescription(empty($parameter["description"]) === TRUE ? NULL : trim($parameter["description"]))
            ->setIsPublic($parameter["isPublic"] ?? FALSE)
            ->setPicture($cover);
        foreach ($deck->getDeckCards()->toArray() as $deckCard) {
            $key = $deckCard->getCard()->getId() . "|" . $deckCard->getZone();
            if (isset($wanted[$key]) === FALSE) {
                $deck->removeDeckCard($deckCard);
                continue;
            }
            $deckCard->setQuantity($wanted[$key]["quantity"])->setPicture($wanted[$key]["picture"]);
            unset($wanted[$key]);
        }
        foreach ($wanted as $item) {
            $deck->addDeckCard((new DeckCard())->setCard($item["card"])->setZone($item["zone"])->setQuantity($item["quantity"])->setPicture($item["picture"]));
        }
        return NULL;
    }

    private function findOwned(string $jwt, string $uuid): ?DeckEntity
    {
        $user = $this->customGenericService->customGenericCheckJwt($jwt);
        $deck = $this->deckRepository->findInfo($uuid);
        return $deck !== NULL && $deck->getUser() === $user ? $deck : NULL;
    }

    private function serialize(DeckEntity $deck): array
    {
        return [
            ...$this->customGenericService->getInfoSerialize([$deck], ["deck_info", "search_card"])[0],
            "validation" => $this->getValidation($deck),
        ];
    }

    private function notFound(): array
    {
        return ["error" => "Deck not found.", "httpCode" => Response::HTTP_NOT_FOUND];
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
