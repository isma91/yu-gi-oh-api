<?php

namespace App\Service\Import;

/**
 * Turn the source payloads into one normalized array, YGOPRODeck first then YGOResources to fill the gaps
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
    private const YGORESOURCES_LINK_ARROWS = [
        "7" => "Top-Left", "8" => "Top", "9" => "Top-Right", "4" => "Left",
        "6" => "Right", "1" => "Bottom-Left", "2" => "Bottom", "3" => "Bottom-Right",
    ];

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
            "images" => array_map(fn(array $image) => [
                "id" => (int)$image["id"],
                "picture" => $image["image_url"] ?? NULL,
                "pictureSmall" => $image["image_url_small"] ?? NULL,
                "artwork" => $image["image_url_cropped"] ?? NULL,
            ], $en["card_images"] ?? []),
        ];
    }

    /**
     * Official texts and prints come from YGOResources, its stats are only used when YGOPRODeck has none
     */
    public function mergeYgoResources(array $card, ?array $cardData): array
    {
        if (empty($cardData) === TRUE) {
            return $card;
        }
        $resEn = $cardData["en"] ?? NULL;
        $resFr = $cardData["fr"] ?? NULL;
        if ($resEn !== NULL) {
            $card["texts"]["en"] = $this->fillNull($card["texts"]["en"], $this->getYgoResourcesTexts($resEn));
            $card = $this->fillStats($card, $resEn);
        }
        if ($resFr !== NULL) {
            $card["texts"]["fr"] = $this->fillNull($this->getYgoResourcesTexts($resFr), $card["texts"]["fr"] ?? []);
        }
        $card["prints"] = $this->mergePrints($card["prints"], $resEn["prints"] ?? [], $resFr["prints"] ?? []);
        return $card;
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

    private function getYgoResourcesTexts(array $data): array
    {
        return [
            "name" => $this->cleanText($data["name"] ?? NULL),
            "description" => $this->cleanText($data["effectText"] ?? NULL),
            "pendulumDescription" => $this->cleanText($data["pendulumEffectText"] ?? NULL),
        ];
    }

    private function cleanText(mixed $text): ?string
    {
        if (is_string($text) === FALSE) {
            return NULL;
        }
        $text = trim(str_replace("\r\n", "\n", $text));
        return $text === "" ? NULL : $text;
    }

    private function fillNull(array $values, ?array $fallback): array
    {
        foreach ($fallback ?? [] as $key => $value) {
            if (($values[$key] ?? NULL) === NULL) {
                $values[$key] = $value;
            }
        }
        return $values;
    }

    private function fillStats(array $card, array $res): array
    {
        if ($card["category"] !== self::CATEGORY_MONSTER && $card["category"] !== self::CATEGORY_TOKEN) {
            return $card;
        }
        foreach (["atk", "def"] as $stat) {
            $unknownKey = "is" . ucfirst($stat) . "Unknown";
            if ($card[$stat] === NULL && $card[$unknownKey] === FALSE && isset($res[$stat])) {
                [$card[$stat], $card[$unknownKey]] = $this->getStat($res[$stat]);
            }
        }
        foreach (["level", "rank", "linkRating", "pendulumScale"] as $stat) {
            if ($card[$stat] === NULL && is_numeric($res[$stat] ?? NULL)) {
                $card[$stat] = (int)$res[$stat];
            }
        }
        if ($card["attribute"] === NULL && empty($res["attribute"]) === FALSE) {
            $card["attribute"] = ucfirst(strtolower($res["attribute"]));
        }
        if (empty($card["linkArrows"]) === TRUE && empty($res["linkArrows"]) === FALSE) {
            $arrows = array_map(fn(string $digit) => self::YGORESOURCES_LINK_ARROWS[$digit] ?? NULL, str_split((string)$res["linkArrows"]));
            $card["linkArrows"] = array_values(array_unique(array_filter($arrows)));
        }
        return $card;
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

    private function mergePrints(array $prints, array $resEnPrints, array $resFrPrints): array
    {
        $enDates = [];
        foreach ($resEnPrints as $resPrint) {
            $enDates[$resPrint["code"] ?? ""] = $this->getDate($resPrint["date"] ?? NULL);
        }
        $setNameByCode = [];
        foreach ($prints as $key => $print) {
            $prints[$key]["releaseDate"] = $enDates[$print["code"]] ?? NULL;
            $setNameByCode[$print["code"]] ??= $print["setName"];
        }
        foreach ($resEnPrints as $resPrint) {
            $code = trim((string)($resPrint["code"] ?? ""));
            if ($code !== "" && array_key_exists($code, $setNameByCode) === FALSE) {
                $print = $this->getYgoResourcesPrint($code, "en", NULL, $resPrint);
                $prints[$this->getPrintKey($print)] = $print;
            }
        }
        foreach ($resFrPrints as $resPrint) {
            $code = trim((string)($resPrint["code"] ?? ""));
            if ($code === "") {
                continue;
            }
            $setName = NULL;
            foreach (["-EN", "-E", "-"] as $enRegion) {
                $setName ??= $setNameByCode[preg_replace("/^([A-Z0-9]+)-FR?(?=[A-Z]?\d)/", "$1" . $enRegion, $code)] ?? NULL;
            }
            $print = $this->getYgoResourcesPrint($code, "fr", $setName, $resPrint);
            $prints[$this->getPrintKey($print)] = $print;
        }
        return $prints;
    }

    private function getYgoResourcesPrint(string $code, string $language, ?string $setName, array $resPrint): array
    {
        return [
            "code" => $code,
            "language" => $language,
            "setName" => $setName,
            "rarity" => NULL,
            "rarityCode" => NULL,
            "releaseDate" => $this->getDate($resPrint["date"] ?? NULL),
        ];
    }

    private function getPrintKey(array $print): string
    {
        return $print["language"] . "|" . $print["code"] . "|" . ($print["rarity"] ?? "");
    }
}
