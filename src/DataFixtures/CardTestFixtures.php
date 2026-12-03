<?php

namespace App\DataFixtures;

use App\Entity\Card;
use App\Entity\CardImportState;
use App\Service\Import\CardImporter;
use App\Service\Import\CardMapper;
use App\Service\Import\ReferenceResolver;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * A few cards of each kind for the tests, built with the real import services from payloads shaped like the APIs
 */
class CardTestFixtures extends Fixture implements FixtureGroupInterface
{
    public const SET_CODE = "LOB";
    public const SET_NAME = "Legend of Blue Eyes White Dragon";

    public function __construct(
        private readonly CardMapper $cardMapper,
        private readonly CardImporter $cardImporter,
        private readonly ReferenceResolver $referenceResolver
    )
    {
    }

    public function load(ObjectManager $manager): void
    {
        $this->referenceResolver->clear();
        $this->referenceResolver->upsertSet(self::SET_NAME, self::SET_CODE, 126, "2002-03-08");
        foreach (self::getCards() as ["en" => $en, "fr" => $fr, "ygoresources" => $ygoResources]) {
            $card = new Card();
            $data = $this->cardMapper->mapYgoProDeck($en, $fr);
            $this->cardImporter->applyYgoProDeck($card, $data);
            if ($ygoResources !== NULL) {
                $this->cardImporter->applyYgoResources($card, $this->cardMapper->mapYgoResources($ygoResources));
            }
            foreach ($this->cardImporter->applyPictures($card, $data["pictureIds"]) as $picture) {
                $picture->setPicture("picture.jpg")->setPictureSmall("picture_small.jpg")->setArtwork("artwork.jpg");
            }
            $manager->persist($card);
            $manager->persist((new CardImportState())->setCard($card));
        }
        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ["card-test"];
    }

    /**
     * @return array<array{en: array, fr: ?array, ygoresources: ?array}>
     */
    public static function getCards(): array
    {
        return [
            [
                "en" => [
                    "id" => 89631139, "name" => "Blue-Eyes White Dragon", "typeline" => ["Dragon", "Normal"],
                    "type" => "Normal Monster", "frameType" => "normal", "race" => "Dragon", "attribute" => "LIGHT",
                    "desc" => "This legendary dragon is a powerful engine of destruction.",
                    "atk" => 3000, "def" => 2500, "level" => 8, "archetype" => "Blue-Eyes",
                    "card_sets" => [["set_name" => self::SET_NAME, "set_code" => "LOB-001", "set_rarity" => "Ultra Rare", "set_rarity_code" => "(UR)"]],
                    "card_images" => [["id" => 89631139]],
                    "misc_info" => [["konami_id" => 4007, "tcg_date" => "2002-03-08", "ocg_date" => "1999-03-06", "formats" => ["TCG", "OCG", "TCG"], "has_effect" => 0]],
                ],
                "fr" => ["id" => 89631139, "name" => "Dragon Blanc aux Yeux Bleus", "desc" => "Texte YGOPRODeck du dragon."],
                "ygoresources" => [
                    "en" => ["name" => "Blue-Eyes White Dragon", "effectText" => "Official english text.", "prints" => [["code" => "LOB-001", "date" => "2002-03-08"]]],
                    "fr" => ["name" => "Dragon Blanc aux Yeux Bleus", "effectText" => "Ce dragon légendaire est un puissant moteur de destruction.", "prints" => [["code" => "LOB-F001", "date" => "2002-10-01"], ["code" => "LOB-FR001", "date" => "????-??-??"]]],
                ],
            ],
            [
                "en" => [
                    "id" => 15308295, "name" => "Abyss Actor - Comic Relief", "typeline" => ["Fiend", "Pendulum", "Effect"],
                    "type" => "Pendulum Effect Monster", "frameType" => "effect_pendulum", "race" => "Fiend", "attribute" => "DARK",
                    "desc" => "[ Pendulum Effect ] Pendulum text. [ Monster Effect ] Monster text.",
                    "pend_desc" => "You can target 1 \"Abyss Actor\" Pendulum Monster you control.", "monster_desc" => "You take no battle damage from attacks involving this card.",
                    "atk" => 1000, "def" => 2000, "level" => 3, "scale" => 8, "archetype" => "Abyss Actor",
                    "card_images" => [["id" => 15308295]],
                    "misc_info" => [["konami_id" => 13863, "tcg_date" => "2018-02-08", "formats" => ["TCG"], "has_effect" => 1]],
                ],
                "fr" => [
                    "id" => 15308295, "name" => "Acteur des Abysses - Soulagement Comique",
                    "pend_desc" => "You can target 1 \"Abyss Actor\" Pendulum Monster you control.", "monster_desc" => "Vous ne recevez aucun dommage de combat.",
                ],
                "ygoresources" => NULL,
            ],
            [
                "en" => [
                    "id" => 1861629, "name" => "Decode Talker", "typeline" => ["Cyberse", "Link", "Effect"],
                    "type" => "Link Monster", "frameType" => "link", "race" => "Cyberse", "attribute" => "DARK",
                    "desc" => "2+ Effect Monsters", "atk" => 2300, "linkval" => 3, "linkmarkers" => ["Top", "Bottom-Left", "Bottom-Right"],
                    "card_images" => [["id" => 1861629], ["id" => 1861630]],
                    "misc_info" => [["konami_id" => 13036, "tcg_date" => "2017-05-12", "formats" => ["TCG", "OCG"], "has_effect" => 1]],
                ],
                "fr" => NULL,
                "ygoresources" => NULL,
            ],
            [
                "en" => [
                    "id" => 14558127, "name" => "Ash Blossom & Joyous Spring", "typeline" => ["Zombie", "Tuner", "Effect"],
                    "type" => "Tuner Monster", "frameType" => "effect", "race" => "Zombie", "attribute" => "FIRE",
                    "desc" => "When a card or effect is activated that includes any of these effects (Quick Effect): You can discard this card; negate that effect.",
                    "atk" => 0, "def" => 1800, "level" => 3,
                    "card_images" => [["id" => 14558127]],
                    "misc_info" => [["konami_id" => 12950, "tcg_date" => "2017-02-09", "formats" => ["TCG", "OCG"], "has_effect" => 1]],
                ],
                "fr" => NULL,
                "ygoresources" => NULL,
            ],
            [
                "en" => [
                    "id" => 55144522, "name" => "Pot of Greed", "type" => "Spell Card", "frameType" => "spell", "race" => "Normal",
                    "desc" => "Draw 2 cards.", "card_images" => [["id" => 55144522]],
                    "misc_info" => [["konami_id" => 4844, "tcg_date" => "2002-03-08", "formats" => ["TCG"], "has_effect" => 1]],
                ],
                "fr" => ["id" => 55144522, "name" => "Pot de Cupidité", "desc" => "Piochez 2 cartes."],
                "ygoresources" => NULL,
            ],
            [
                "en" => [
                    "id" => 44052075, "name" => "Ancient Gear Token", "type" => "Token", "frameType" => "token", "race" => "Machine",
                    "desc" => "This card can be used as an \"Ancient Gear Token\".", "card_images" => [["id" => 44052075]],
                    "misc_info" => [["konami_id" => 3999, "formats" => ["TCG"], "has_effect" => 1]],
                ],
                "fr" => NULL,
                "ygoresources" => NULL,
            ],
        ];
    }
}
