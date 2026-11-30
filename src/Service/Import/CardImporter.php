<?php

namespace App\Service\Import;

use App\Entity\Card;
use App\Entity\CardPicture;
use App\Entity\CardPrint;
use App\Entity\CardTextHistory;
use App\Entity\CardTranslation;
use DateTime;
use DateTimeInterface;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Apply the normalized data of CardMapper on a Card
 */
class CardImporter
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReferenceResolver $referenceResolver
    )
    {
    }

    /**
     * @return string[] what changed, for the import log
     */
    public function apply(Card $card, array $data): array
    {
        $changes = [];
        $card->setYgoprodeckId($data["ygoprodeckId"])
            ->setKonamiId($data["konamiId"] ?? $card->getKonamiId())
            ->setLevel($data["level"])
            ->setRank($data["rank"])
            ->setLinkRating($data["linkRating"])
            ->setPendulumScale($data["pendulumScale"])
            ->setAtk($data["atk"])
            ->setIsAtkUnknown($data["isAtkUnknown"])
            ->setDef($data["def"])
            ->setIsDefUnknown($data["isDefUnknown"])
            ->setIsEffect($data["isEffect"])
            ->setIsPendulum($data["isPendulum"])
            ->setTcgReleaseDate($this->getDate($data["tcgReleaseDate"], $card->getTcgReleaseDate()))
            ->setOcgReleaseDate($this->getDate($data["ocgReleaseDate"], $card->getOcgReleaseDate()))
            ->setRemovedAt(NULL);
        $this->applyReferences($card, $data);
        foreach (["en", "fr"] as $language) {
            if ($this->applyTexts($card, $language, $data["texts"][$language] ?? NULL) === TRUE) {
                $changes[] = "text " . $language;
            }
        }
        $printChange = $this->applyPrints($card, $data["prints"]);
        if ($printChange !== NULL) {
            $changes[] = $printChange;
        }
        return $changes;
    }

    /**
     * A picture already known on another Card is moved, YGOPRODeck can merge two cards into one
     * @return array<int, array{entity: CardPicture, urls: array}> pictures with missing files
     */
    public function applyPictures(Card $card, array $images): array
    {
        $toDownload = [];
        foreach ($images as $image) {
            $cardPicture = $this->findPicture($card, $image["id"]);
            if ($cardPicture === NULL) {
                $cardPicture = (new CardPicture())->setIdYGO($image["id"]);
                $this->em->persist($cardPicture);
            }
            if ($cardPicture->getCard() !== $card) {
                $cardPicture->getCard()?->removePicture($cardPicture);
                $card->addPicture($cardPicture);
            }
            if (PictureImporter::isComplete($cardPicture) === FALSE) {
                $toDownload[] = ["entity" => $cardPicture, "urls" => $image];
            }
        }
        return $toDownload;
    }

    private function findPicture(Card $card, int $idYGO): ?CardPicture
    {
        foreach ($card->getPictures() as $cardPicture) {
            if ($cardPicture->getIdYGO() === $idYGO) {
                return $cardPicture;
            }
        }
        return $this->em->getRepository(CardPicture::class)->findOneBy(["idYGO" => $idYGO]);
    }

    /**
     * Same instance when the date is unchanged, Doctrine compares DateTime by reference
     */
    private function getDate(?string $value, ?DateTimeInterface $current): ?DateTimeInterface
    {
        if ($value === NULL) {
            return NULL;
        }
        return $current?->format("Y-m-d") === $value ? $current : new DateTime($value);
    }

    private function applyReferences(Card $card, array $data): void
    {
        $category = $this->referenceResolver->getCategory($data["category"]);
        $card->setCategory($category)
            ->setSubCategory($data["subCategory"] === NULL ? NULL : $this->referenceResolver->getSubCategory($category, $data["subCategory"]))
            ->setType($data["type"] === NULL ? NULL : $this->referenceResolver->getType($data["type"]))
            ->setAttribute($data["attribute"] === NULL ? NULL : $this->referenceResolver->getAttribute($data["attribute"]));
        $this->syncCollection($card->getSubTypes(), array_map([$this->referenceResolver, "getSubType"], $data["subTypes"]), [$card, "addSubType"], [$card, "removeSubType"]);
        $this->syncCollection($card->getArchetypes(), array_map([$this->referenceResolver, "getArchetype"], $data["archetypes"]), [$card, "addArchetype"], [$card, "removeArchetype"]);
        $this->syncCollection($card->getLinkArrows(), array_map([$this->referenceResolver, "getLinkArrow"], $data["linkArrows"]), [$card, "addLinkArrow"], [$card, "removeLinkArrow"]);
        $this->syncCollection($card->getFormats(), array_map([$this->referenceResolver, "getFormat"], $data["formats"]), [$card, "addFormat"], [$card, "removeFormat"]);
    }

    private function syncCollection(Collection $current, array $wanted, callable $add, callable $remove): void
    {
        foreach ($current->toArray() as $entity) {
            if (in_array($entity, $wanted, TRUE) === FALSE) {
                $remove($entity);
            }
        }
        foreach ($wanted as $entity) {
            $add($entity);
        }
    }

    /**
     * The replaced text goes to CardTextHistory, a translation is never removed when a source loses it
     * @return bool TRUE when the text changed
     */
    private function applyTexts(Card $card, string $language, ?array $texts): bool
    {
        $translation = $card->getTranslation($language);
        $old = $translation === NULL ? NULL : [
            "name" => $translation->getName(),
            "description" => $translation->getDescription(),
            "pendulumDescription" => $translation->getPendulumDescription(),
        ];
        $new = [
            "name" => $texts["name"] ?? $old["name"] ?? NULL,
            "description" => $texts["description"] ?? NULL,
            "pendulumDescription" => $texts["pendulumDescription"] ?? NULL,
        ];
        if ($new["name"] === NULL || $old === $new) {
            return FALSE;
        }
        if ($old !== NULL) {
            $history = (new CardTextHistory())
                ->setLanguage($language)
                ->setName($old["name"])
                ->setDescription($old["description"])
                ->setPendulumDescription($old["pendulumDescription"])
                ->setReplacedAt(new DateTime());
            $card->addTextHistory($history);
            $this->em->persist($history);
        }
        if ($translation === NULL) {
            $translation = (new CardTranslation())->setLanguage($language);
            $card->addTranslation($translation);
            $this->em->persist($translation);
        }
        $translation->setName($new["name"])
            ->setSlugName($this->referenceResolver->slugify($new["name"]))
            ->setDescription($new["description"])
            ->setSlugDescription($this->slugifyNullable($new["description"]))
            ->setPendulumDescription($new["pendulumDescription"])
            ->setSlugPendulumDescription($this->slugifyNullable($new["pendulumDescription"]));
        return TRUE;
    }

    private function slugifyNullable(?string $text): ?string
    {
        return $text === NULL ? NULL : $this->referenceResolver->slugify($text);
    }

    /**
     * @return string|null summary of the change, NULL when nothing changed
     */
    private function applyPrints(Card $card, array $prints): ?string
    {
        $existing = [];
        foreach ($card->getPrints() as $cardPrint) {
            $existing[$this->getPrintKey($cardPrint->getLanguage(), $cardPrint->getCode(), $cardPrint->getRarity()?->getName())] = $cardPrint;
        }
        $nbAdded = 0;
        $nbUpdated = 0;
        $seen = [];
        foreach ($prints as $print) {
            $key = $this->getPrintKey($print["language"], $print["code"], $print["rarity"]);
            if (isset($seen[$key]) === TRUE) {
                continue;
            }
            $seen[$key] = TRUE;
            $cardPrint = $existing[$key] ?? NULL;
            unset($existing[$key]);
            if ($cardPrint === NULL) {
                $cardPrint = (new CardPrint())->setCode($print["code"])->setLanguage($print["language"]);
                $card->addPrint($cardPrint);
                $this->em->persist($cardPrint);
                $nbAdded++;
            }
            $set = NULL;
            if ($print["setName"] !== NULL) {
                $set = $this->referenceResolver->getSet($print["setName"], explode("-", $print["code"])[0]);
            }
            $rarity = $print["rarity"] === NULL ? NULL : $this->referenceResolver->getRarity($print["rarity"], $print["rarityCode"]);
            $releaseDate = $this->getDate($print["releaseDate"], $cardPrint->getReleaseDate());
            $isChanged = $cardPrint->getSet() !== $set || $cardPrint->getRarity() !== $rarity
                || $cardPrint->getReleaseDate()?->format("Y-m-d") !== $releaseDate?->format("Y-m-d");
            if ($isChanged === TRUE) {
                $cardPrint->setSet($set)->setRarity($rarity)->setReleaseDate($releaseDate);
                $nbUpdated += $cardPrint->getId() === NULL ? 0 : 1;
            }
        }
        foreach ($existing as $cardPrint) {
            $card->removePrint($cardPrint);
        }
        if ($nbAdded === 0 && $nbUpdated === 0 && count($existing) === 0) {
            return NULL;
        }
        return sprintf("prints +%d ~%d -%d", $nbAdded, $nbUpdated, count($existing));
    }

    private function getPrintKey(string $language, string $code, ?string $rarity): string
    {
        return $language . "|" . $code . "|" . ($rarity === NULL ? "" : $this->referenceResolver->slugify($rarity));
    }
}
