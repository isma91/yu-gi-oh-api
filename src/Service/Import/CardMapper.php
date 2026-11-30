<?php

namespace App\Service\Import;

/**
 * Turn the source payloads into normalized arrays: YGOPRODeck gives the structure, stats, english prints and pictures,
 * YGOResources the official texts and the french prints
 */
class CardMapper
{
    public const CATEGORY_MONSTER = "Monster";
    public const CATEGORY_SPELL = "Spell";
    public const CATEGORY_TRAP = "Trap";
    public const CATEGORY_TOKEN = "Token";
    private const EXTRA_FRAME_TYPES = ["fusion" => "Fusion", "synchro" => "Synchro", "xyz" => "Xyz", "ritual" => "Ritual", "link" => "Link"];
    private const TYPELINE_NOT_SUB_TYPE = ["Effect", "Normal", "Pendulum", "Fusion", "Synchro", "Xyz", "Ritual", "Link"];
    private const UNKNOWN_STAT = -1;

    public function isSkill(array $card): bool
    {
        return ($card["frameType"] ?? "") === "skill" || ($card["type"] ?? "") === "Skill Card";
    }

    /**
     * Only YGOPRODeck data, its hash tells if the card changed since the last import
     */
    public function mapYgoProDeck(array $en, ?array $fr): array
    {
        $misc = $en["misc_info"][0] ?? [];
        $frameType = (string)($en["frameType"] ?? "");
        $category = $this->getCategory($frameType);
        $isMonster = $category === self::CATEGORY_MONSTER;
        $typeline = array_values(array_filter($en["typeline"] ?? [], fn($value) => is_string($value) && $value !== ""));
        $race = (string)($en["race"] ?? "");
        $extraType = self::EXTRA_FRAME_TYPES[explode("_", $frameType)[0]] ?? NULL;
        $isPendulum = str_ends_with($frameType, "_pendulum") || in_array("Pendulum", $typeline, TRUE);
        $level = isset($en["level"]) ? (int)$en["level"] : NULL;
        [$atk, $isAtkUnknown] = $this->getStat($en["atk"] ?? NULL);
        [$def, $isDefUnknown] = $extraType === "Link" ? [NULL, FALSE] : $this->getStat($en["def"] ?? NULL);
        $texts = ["en" => $this->getTexts($en, $isPendulum)];
        $texts["fr"] = $fr === NULL ? NULL : $this->getFrTexts($this->getTexts($fr, $isPendulum), $texts["en"]);
        return [
            "ygoprodeckId" => (int)$en["id"],
            "konamiId" => isset($misc["konami_id"]) ? (int)$misc["konami_id"] : NULL,
            "category" => $category,
            "subCategory" => $isMonster ? $extraType : ($category === self::CATEGORY_TOKEN || $race === "" ? NULL : $race),
            "type" => ($isMonster || $category === self::CATEGORY_TOKEN) && $race !== "" ? $race : NULL,
            "attribute" => isset($en["attribute"]) ? ucfirst(strtolower($en["attribute"])) : NULL,
            "subTypes" => array_values(array_diff($typeline, [$race, ...self::TYPELINE_NOT_SUB_TYPE])),
            "archetypes" => empty($en["archetype"]) ? [] : [(string)$en["archetype"]],
            "linkArrows" => array_values(array_unique($en["linkmarkers"] ?? [])),
            "level" => $extraType === "Xyz" || $extraType === "Link" ? NULL : $level,
            "rank" => $extraType === "Xyz" ? $level : NULL,
            "linkRating" => isset($en["linkval"]) ? (int)$en["linkval"] : NULL,
            "pendulumScale" => isset($en["scale"]) ? (int)$en["scale"] : NULL,
            "atk" => $atk,
            "isAtkUnknown" => $isAtkUnknown,
            "def" => $def,
            "isDefUnknown" => $isDefUnknown,
            "isEffect" => $this->getIsEffect($category, $typeline, $misc),
            "isPendulum" => $isPendulum,
            "tcgReleaseDate" => $this->getDate($misc["tcg_date"] ?? NULL),
            "ocgReleaseDate" => $this->getDate($misc["ocg_date"] ?? NULL),
            "formats" => array_values(array_unique($misc["formats"] ?? [])),
            "texts" => $texts,
            "prints" => $this->getYgoProDeckPrints($en["card_sets"] ?? []),
            "pictureIds" => array_map(fn(array $image) => (int)$image["id"], $en["card_images"] ?? []),
        ];
    }

    /**
     * @return array{texts: array<string, ?array>, prints: array}
     */
    public function mapYgoResources(array $cardData): array
    {
        $texts = [];
        $prints = [];
        foreach (["en", "fr"] as $language) {
            $data = $cardData[$language] ?? NULL;
            $texts[$language] = $data === NULL ? NULL : [
                "name" => $this->cleanText($data["name"] ?? NULL),
                "description" => $this->cleanText($data["effectText"] ?? NULL),
                "pendulumDescription" => $this->cleanText($data["pendulumEffectText"] ?? NULL),
            ];
            foreach ($data["prints"] ?? [] as $print) {
                $code = trim((string)($print["code"] ?? ""));
                if ($code !== "") {
                    $prints[$language . "|" . $code] = ["code" => $code, "language" => $language, "releaseDate" => $this->getDate($print["date"] ?? NULL)];
                }
            }
        }
        return ["texts" => $texts, "prints" => array_values($prints)];
    }

    /**
     * Data missing while the kind of card says it should exist, a NULL field is often normal
     * (no pendulum text outside pendulums, no ATK on a spell, no french text for an OCG only card...)
     * @return string[]
     */
    public function getAnomalies(array $data): array
    {
        $anomalies = [];
        $en = $data["texts"]["en"];
        if ($en["name"] === NULL || $en["description"] === NULL) {
            $anomalies[] = "english name or text missing";
        }
        if ($data["isPendulum"] === TRUE && ($en["pendulumDescription"] === NULL || $data["pendulumScale"] === NULL)) {
            $anomalies[] = "pendulum text or scale missing";
        }
        if ($data["category"] !== self::CATEGORY_MONSTER) {
            return $anomalies;
        }
        if ($data["type"] === NULL || $data["attribute"] === NULL) {
            $anomalies[] = "monster type or attribute missing";
        }
        if ($data["atk"] === NULL && $data["isAtkUnknown"] === FALSE) {
            $anomalies[] = "ATK missing";
        }
        $isLink = $data["subCategory"] === "Link";
        if ($isLink === FALSE && $data["def"] === NULL && $data["isDefUnknown"] === FALSE) {
            $anomalies[] = "DEF missing";
        }
        $starKey = match ($data["subCategory"]) {
            "Xyz" => "rank",
            "Link" => "linkRating",
            default => "level",
        };
        if ($data[$starKey] === NULL) {
            $anomalies[] = $starKey . " missing";
        }
        if ($isLink === TRUE && empty($data["linkArrows"]) === TRUE) {
            $anomalies[] = "link arrows missing";
        }
        return $anomalies;
    }

    private function getCategory(string $frameType): string
    {
        return match ($frameType) {
            "spell" => self::CATEGORY_SPELL,
            "trap" => self::CATEGORY_TRAP,
            "token" => self::CATEGORY_TOKEN,
            default => self::CATEGORY_MONSTER,
        };
    }

    private function getStat(mixed $value): array
    {
        if (is_numeric($value) === FALSE) {
            return [NULL, FALSE];
        }
        return (int)$value === self::UNKNOWN_STAT ? [NULL, TRUE] : [(int)$value, FALSE];
    }

    private function getIsEffect(string $category, array $typeline, array $misc): ?bool
    {
        if ($category === self::CATEGORY_TOKEN) {
            return FALSE;
        }
        if ($category !== self::CATEGORY_MONSTER) {
            return NULL;
        }
        if (empty($typeline) === FALSE) {
            return in_array("Effect", $typeline, TRUE);
        }
        return isset($misc["has_effect"]) ? (bool)$misc["has_effect"] : NULL;
    }

    private function getDate(mixed $value): ?string
    {
        return is_string($value) && preg_match("/^\d{4}-\d{2}-\d{2}$/", $value) === 1 ? $value : NULL;
    }

    private function getTexts(array $card, bool $isPendulum): array
    {
        $description = $isPendulum && isset($card["monster_desc"]) ? $card["monster_desc"] : ($card["desc"] ?? NULL);
        return [
            "name" => $this->cleanText($card["name"] ?? NULL),
            "description" => $this->cleanText($description),
            "pendulumDescription" => $isPendulum ? $this->cleanText($card["pend_desc"] ?? NULL) : NULL,
        ];
    }

    /**
     * YGOPRODeck falls back to the english text when there is no translation
     */
    private function getFrTexts(array $fr, array $en): ?array
    {
        if ($fr["pendulumDescription"] !== NULL && $fr["pendulumDescription"] === $en["pendulumDescription"]) {
            $fr["pendulumDescription"] = NULL;
        }
        if ($fr["description"] !== NULL && $fr["description"] === $en["description"]) {
            return $fr["pendulumDescription"] === NULL ? NULL : [...$fr, "description" => NULL];
        }
        return $fr;
    }


    private function cleanText(mixed $text): ?string
    {
        if (is_string($text) === FALSE) {
            return NULL;
        }
        $text = trim(str_replace("\r\n", "\n", $text));
        return $text === "" ? NULL : $text;
    }



    private function getYgoProDeckPrints(array $cardSets): array
    {
        $prints = [];
        foreach ($cardSets as $cardSet) {
            $code = trim((string)($cardSet["set_code"] ?? ""));
            if ($code === "") {
                continue;
            }
            $rarity = trim((string)($cardSet["set_rarity"] ?? ""));
            $print = [
                "code" => $code,
                "language" => "en",
                "setName" => trim((string)($cardSet["set_name"] ?? "")) ?: NULL,
                "rarity" => $rarity === "" ? NULL : $rarity,
                "rarityCode" => trim((string)($cardSet["set_rarity_code"] ?? ""), " ()") ?: NULL,
                "releaseDate" => NULL,
            ];
            $prints[$this->getPrintKey($print)] = $print;
        }
        return $prints;
    }



    private function getPrintKey(array $print): string
    {
        return $print["language"] . "|" . $print["code"] . "|" . ($print["rarity"] ?? "");
    }
}
