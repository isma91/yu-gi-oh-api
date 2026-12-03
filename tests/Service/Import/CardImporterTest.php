<?php

namespace App\Tests\Service\Import;

use App\DataFixtures\CardTestFixtures;
use App\Entity\Card;
use App\Service\Import\CardImporter;
use App\Service\Import\CardMapper;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Nothing is flushed, the cards only live in the EntityManager of the test
 */
class CardImporterTest extends KernelTestCase
{
    private CardMapper $mapper;
    private CardImporter $importer;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->mapper = self::getContainer()->get(CardMapper::class);
        $this->importer = self::getContainer()->get(CardImporter::class);
    }

    private function getBlueEyes(): array
    {
        return CardTestFixtures::getCards()[0];
    }

    private function getTranslationNames(Card $card): array
    {
        $names = [];
        foreach ($card->getTranslations() as $language => $translation) {
            $names[$language] = [$translation->getSource(), $translation->getName()];
        }
        return $names;
    }

    public function testYgoProDeckNeverOverwritesTheOfficialFrenchText(): void
    {
        ["en" => $en, "fr" => $fr, "ygoresources" => $ygoResources] = $this->getBlueEyes();
        $card = new Card();
        $this->importer->applyYgoProDeck($card, $this->mapper->mapYgoProDeck($en, $fr));
        $this->assertSame(["ygoprodeck", "Texte YGOPRODeck du dragon."], [$card->getTranslation("fr")->getSource(), $card->getTranslation("fr")->getDescription()]);

        $this->importer->applyYgoResources($card, $this->mapper->mapYgoResources($ygoResources));
        $this->assertSame("ygoresources", $card->getTranslation("fr")->getSource());
        $this->assertStringStartsWith("Ce dragon", $card->getTranslation("fr")->getDescription());
        $this->assertCount(0, $card->getTextHistories(), "a source replaced by the preferred one is not an history");

        $this->importer->applyYgoProDeck($card, $this->mapper->mapYgoProDeck($en, [...$fr, "desc" => "Autre texte YGOPRODeck."]));
        $this->assertStringStartsWith("Ce dragon", $card->getTranslation("fr")->getDescription());
        $this->assertSame(["ygoprodeck", "Blue-Eyes White Dragon"], $this->getTranslationNames($card)["en"]);
    }

    public function testTextChangedByItsSourceGoesToHistory(): void
    {
        ["en" => $en] = $this->getBlueEyes();
        $card = new Card();
        $this->importer->applyYgoProDeck($card, $this->mapper->mapYgoProDeck($en, NULL));
        $changes = $this->importer->applyYgoProDeck($card, $this->mapper->mapYgoProDeck([...$en, "name" => "Blue-Eyes White Dragon (errata)"], NULL));
        $this->assertSame(["text en (ygoprodeck)"], $changes);
        $this->assertCount(1, $card->getTextHistories());
        $this->assertSame("Blue-Eyes White Dragon", $card->getTextHistories()->first()->getName());
        $this->assertSame([], $this->importer->applyYgoProDeck($card, $this->mapper->mapYgoProDeck([...$en, "name" => "Blue-Eyes White Dragon (errata)"], NULL)));
    }

    public function testPrintsKeepTheirSource(): void
    {
        ["en" => $en, "ygoresources" => $ygoResources] = $this->getBlueEyes();
        $card = new Card();
        $this->importer->applyYgoProDeck($card, $this->mapper->mapYgoProDeck($en, NULL));
        $this->importer->applyYgoResources($card, $this->mapper->mapYgoResources($ygoResources));
        $prints = [];
        foreach ($card->getPrints() as $print) {
            $prints[$print->getCode()] = [$print->getSource(), $print->getRarity()?->getName(), $print->getSet()?->getName(), $print->getReleaseDate()?->format("Y-m-d")];
        }
        $this->assertSame(["ygoprodeck", "Ultra Rare", CardTestFixtures::SET_NAME, "2002-03-08"], $prints["LOB-001"]);
        $this->assertSame(["ygoresources", NULL, CardTestFixtures::SET_NAME, "2002-10-01"], $prints["LOB-F001"]);

        $this->importer->applyYgoProDeck($card, $this->mapper->mapYgoProDeck([...$en, "card_sets" => []], NULL));
        $codes = array_map(fn($print) => $print->getCode(), $card->getPrints()->getValues());
        $this->assertNotContains("LOB-001", $codes);
        $this->assertContains("LOB-F001", $codes, "YGOPRODeck only removes its own prints");
    }
}
