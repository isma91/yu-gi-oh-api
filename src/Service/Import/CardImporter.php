<?php

namespace App\Service\Import;

use App\Entity\Card;
use App\Entity\CardPicture;
use App\Entity\CardPrint;
use App\Entity\CardTextHistory;
use App\Entity\CardTranslation;
use App\Entity\Set;
use DateTime;
use DateTimeInterface;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Apply the data of each source on a Card. Every translation and print keeps its source:
 * a source never overwrites the data of the source preferred for it, so a source can be applied alone.
 */
class CardImporter
{
    public const SOURCE_YGOPRODECK = "ygoprodeck";
    public const SOURCE_YGORESOURCES = "ygoresources";
    private const PREFERRED_TEXT_SOURCE = ["en" => self::SOURCE_YGOPRODECK, "fr" => self::SOURCE_YGORESOURCES];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReferenceResolver $referenceResolver
    )
    {
    }

    /**
     * @return string[] what changed, for the import log
     */
    public function applyYgoProDeck(Card $card, array $data): array
    {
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
        $changes = $this->applyAllTexts($card, $data["texts"], self::SOURCE_YGOPRODECK);
        $printChange = $this->applyPrints($card, $data["prints"], self::SOURCE_YGOPRODECK);
        return $printChange === NULL ? $changes : [...$changes, $printChange];
    }

    /**
     * Official texts, release dates of the english prints and french prints, linked to the Set of the english print
     * @return string[] what changed, for the import log
     */
    public function applyYgoResources(Card $card, array $data): array
    {
        $changes = $this->applyAllTexts($card, $data["texts"], self::SOURCE_YGORESOURCES);
        $ygoProDeckPrints = [];
        foreach ($card->getPrints() as $cardPrint) {
            if ($cardPrint->getSource() === self::SOURCE_YGOPRODECK) {
                $ygoProDeckPrints[$cardPrint->getCode()][] = $cardPrint;
            }
        }
        $prints = [];
        foreach ($data["prints"] as $print) {
            if ($print["language"] === "en" && isset($ygoProDeckPrints[$print["code"]]) === TRUE) {
                foreach ($ygoProDeckPrints[$print["code"]] as $cardPrint) {
                    if ($cardPrint->getReleaseDate() === NULL && $print["releaseDate"] !== NULL) {
                        $cardPrint->setReleaseDate(new DateTime($print["releaseDate"]));
                    }
                }
                continue;
            }
            $prints[] = [...$print, "rarity" => NULL, "rarityCode" => NULL, "set" => $this->findEnglishSet($print, $ygoProDeckPrints)];
        }
        $printChange = $this->applyPrints($card, $prints, self::SOURCE_YGORESOURCES);
        return $printChange === NULL ? $changes : [...$changes, $printChange];
    }

    /**
     * A picture already known on another Card is moved, YGOPRODeck can merge two cards into one
     * @param int[] $pictureIds
     * @return CardPicture[] pictures with missing files
     */
    public function applyPictures(Card $card, array $pictureIds): array
    {
        $toDownload = [];
        foreach ($pictureIds as $pictureId) {
            $cardPicture = $this->findPicture($card, $pictureId);
            if ($cardPicture === NULL) {
                $cardPicture = (new CardPicture())->setIdYGO($pictureId);
                $this->em->persist($cardPicture);
            }
            if ($cardPicture->getCard() !== $card) {
                $cardPicture->getCard()?->removePicture($cardPicture);
                $card->addPicture($cardPicture);
            }
            if (PictureImporter::isComplete($cardPicture) === FALSE) {
                $toDownload[] = $cardPicture;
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
     * @param array<string, ?array> $texts
     * @return string[]
     */
    private function applyAllTexts(Card $card, array $texts, string $source): array
    {
        $changes = [];
        foreach ($texts as $language => $text) {
            if ($text !== NULL && $this->applyTexts($card, $language, $text, $source) === TRUE) {
                $changes[] = sprintf("text %s (%s)", $language, $source);
            }
        }
        return $changes;
    }

    /**
     * A text changed by its own source goes to CardTextHistory, not a text replaced by the preferred source,
     * a translation is never removed when a source loses it
     * @return bool TRUE when the text changed
     */
    private function applyTexts(Card $card, string $language, array $texts, string $source): bool
    {
        $translation = $card->getTranslation($language);
        $canWrite = $translation === NULL || $translation->getSource() === $source || (self::PREFERRED_TEXT_SOURCE[$language] ?? NULL) === $source;
        if ($canWrite === FALSE || $texts["name"] === NULL) {
            return FALSE;
        }
        $old = $translation === NULL ? NULL : [
            "name" => $translation->getName(),
            "description" => $translation->getDescription(),
            "pendulumDescription" => $translation->getPendulumDescription(),
        ];
        $new = [
            "name" => $texts["name"],
            "description" => $texts["description"],
            "pendulumDescription" => $texts["pendulumDescription"],
        ];
        if ($old === $new) {
            if ($translation->getSource() !== $source) {
                $translation->setSource($source);
            }
            return FALSE;
        }
        if ($old !== NULL && $translation->getSource() === $source) {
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
        $translation->setSource($source)
            ->setName($new["name"])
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
     * French codes are the english ones with the region changed (RP01-FR001 -> RP01-EN001, AST-FR070 -> AST-070),
     * the old ones with another prefix (SDP-F088 -> PSV-088) stay without Set
     * @param array<string, CardPrint[]> $ygoProDeckPrints
     */
    private function findEnglishSet(array $print, array $ygoProDeckPrints): ?Set
    {
        if ($print["language"] !== "fr") {
            return NULL;
        }
        foreach (["-EN", "-E", "-"] as $enRegion) {
            $enCode = preg_replace("/^([A-Z0-9]+)-FR?(?=[A-Z]?\d)/", "$1" . $enRegion, $print["code"]);
            $set = ($ygoProDeckPrints[$enCode][0] ?? NULL)?->getSet();
            if ($set !== NULL) {
                return $set;
            }
        }
        return NULL;
    }

    /**
     * Only the prints of this source are added, updated or removed
     * @return string|null summary of the change, NULL when nothing changed
     */
    private function applyPrints(Card $card, array $prints, string $source): ?string
    {
        $existing = [];
        $otherSourceCodes = [];
        foreach ($card->getPrints() as $cardPrint) {
            if ($cardPrint->getSource() === $source) {
                $existing[$this->getPrintKey($cardPrint->getLanguage(), $cardPrint->getCode(), $cardPrint->getRarity()?->getName())] = $cardPrint;
            } else {
                $otherSourceCodes[$cardPrint->getLanguage() . "|" . $cardPrint->getCode()] = $cardPrint;
            }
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
                $cardPrint = (new CardPrint())->setCode($print["code"])->setLanguage($print["language"])->setSource($source);
                $card->addPrint($cardPrint);
                $this->em->persist($cardPrint);
                $nbAdded++;
            }
            $set = $print["set"] ?? NULL;
            if ($set === NULL && ($print["setName"] ?? NULL) !== NULL) {
                $set = $this->referenceResolver->getSet($print["setName"], explode("-", $print["code"])[0]);
            }
            $rarity = $print["rarity"] === NULL ? NULL : $this->referenceResolver->getRarity($print["rarity"], $print["rarityCode"]);
            $duplicate = $otherSourceCodes[$print["language"] . "|" . $print["code"]] ?? NULL;
            $releaseDate = $print["releaseDate"] !== NULL
                ? $this->getDate($print["releaseDate"], $cardPrint->getReleaseDate())
                : ($cardPrint->getReleaseDate() ?? $duplicate?->getReleaseDate());
            $isChanged = $cardPrint->getSet() !== $set || $cardPrint->getRarity() !== $rarity
                || $cardPrint->getReleaseDate() !== $releaseDate;
            if ($isChanged === TRUE) {
                $cardPrint->setSet($set)->setRarity($rarity)->setReleaseDate($releaseDate);
                $nbUpdated += $cardPrint->getId() === NULL ? 0 : 1;
            }
        }
        foreach ($existing as $cardPrint) {
            $card->removePrint($cardPrint);
        }
        $nbRemoved = count($existing);
        if ($source === self::SOURCE_YGOPRODECK) {
            foreach ($prints as $print) {
                $duplicate = $otherSourceCodes[$print["language"] . "|" . $print["code"]] ?? NULL;
                if ($duplicate !== NULL && $duplicate->getRarity() === NULL) {
                    $card->removePrint($duplicate);
                    unset($otherSourceCodes[$print["language"] . "|" . $print["code"]]);
                    $nbRemoved++;
                }
            }
        }
        if ($nbAdded === 0 && $nbUpdated === 0 && $nbRemoved === 0) {
            return NULL;
        }
        return sprintf("prints %s +%d ~%d -%d", $source, $nbAdded, $nbUpdated, $nbRemoved);
    }

    private function getPrintKey(string $language, string $code, ?string $rarity): string
    {
        return $language . "|" . $code . "|" . ($rarity === NULL ? "" : $this->referenceResolver->slugify($rarity));
    }
}
