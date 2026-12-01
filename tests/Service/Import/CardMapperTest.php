<?php

namespace App\Tests\Service\Import;

use App\DataFixtures\CardTestFixtures;
use App\Service\Import\CardMapper;
use PHPUnit\Framework\TestCase;

class CardMapperTest extends TestCase
{
    private CardMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new CardMapper();
    }

    private function map(int $ygoprodeckId): array
    {
        foreach (CardTestFixtures::getCards() as ["en" => $en, "fr" => $fr]) {
            if ($en["id"] === $ygoprodeckId) {
                return $this->mapper->mapYgoProDeck($en, $fr);
            }
        }
        $this->fail("No fixture card " . $ygoprodeckId);
    }

    public function testNormalMonster(): void
    {
        $data = $this->map(89631139);
        $this->assertSame("Monster", $data["category"]);
        $this->assertNull($data["subCategory"]);
        $this->assertSame("Dragon", $data["type"]);
        $this->assertSame("Light", $data["attribute"]);
        $this->assertSame(8, $data["level"]);
        $this->assertFalse($data["isEffect"]);
        $this->assertSame(["TCG", "OCG"], $data["formats"]);
        $this->assertSame(4007, $data["konamiId"]);
        $this->assertSame([], $this->mapper->getAnomalies($data));
    }

    public function testPendulumKeepsBothTextsAndDropsTheUntranslatedOne(): void
    {
        $data = $this->map(15308295);
        $this->assertTrue($data["isPendulum"]);
        $this->assertSame(8, $data["pendulumScale"]);
        $this->assertSame("You take no battle damage from attacks involving this card.", $data["texts"]["en"]["description"]);
        $this->assertStringStartsWith("You can target", $data["texts"]["en"]["pendulumDescription"]);
        $this->assertSame("Vous ne recevez aucun dommage de combat.", $data["texts"]["fr"]["description"]);
        $this->assertNull($data["texts"]["fr"]["pendulumDescription"], "english text given as french by YGOPRODeck");
    }

    public function testLinkHasNoDefAndNoLevel(): void
    {
        $data = $this->map(1861629);
        $this->assertSame("Link", $data["subCategory"]);
        $this->assertSame(3, $data["linkRating"]);
        $this->assertNull($data["level"]);
        $this->assertNull($data["def"]);
        $this->assertFalse($data["isDefUnknown"]);
        $this->assertSame(["Top", "Bottom-Left", "Bottom-Right"], $data["linkArrows"]);
        $this->assertSame([1861629, 1861630], $data["pictureIds"]);
        $this->assertSame([], $this->mapper->getAnomalies($data));
    }

    public function testTunerIsASubType(): void
    {
        $data = $this->map(14558127);
        $this->assertSame(["Tuner"], $data["subTypes"]);
        $this->assertTrue($data["isEffect"]);
        $this->assertSame(0, $data["atk"]);
    }

    public function testSpellAndTokenHaveNoMonsterAnomaly(): void
    {
        $spell = $this->map(55144522);
        $this->assertSame("Spell", $spell["category"]);
        $this->assertSame("Normal", $spell["subCategory"]);
        $this->assertNull($spell["type"]);
        $this->assertNull($spell["isEffect"]);
        $this->assertSame([], $this->mapper->getAnomalies($spell));
        $token = $this->map(44052075);
        $this->assertSame("Token", $token["category"]);
        $this->assertSame("Machine", $token["type"]);
        $this->assertFalse($token["isEffect"]);
        $this->assertSame([], $this->mapper->getAnomalies($token));
    }

    public function testUnknownStatIsNotAnAnomaly(): void
    {
        $en = CardTestFixtures::getCards()[0]["en"];
        $data = $this->mapper->mapYgoProDeck([...$en, "atk" => -1, "def" => -1], NULL);
        $this->assertNull($data["atk"]);
        $this->assertTrue($data["isAtkUnknown"]);
        $this->assertTrue($data["isDefUnknown"]);
        $this->assertSame([], $this->mapper->getAnomalies($data));
    }

    public function testAnomaliesDependOnTheKindOfCard(): void
    {
        $pendulum = $this->map(15308295);
        $pendulum["texts"]["en"]["pendulumDescription"] = NULL;
        $this->assertSame([], $this->mapper->getAnomalies($pendulum), "a pendulum can have no pendulum effect");
        $pendulum["pendulumScale"] = NULL;
        $this->assertSame(["pendulum scale missing"], $this->mapper->getAnomalies($pendulum));
        $xyz = [...$this->map(89631139), "subCategory" => "Xyz", "level" => NULL, "rank" => NULL];
        $this->assertSame(["rank missing"], $this->mapper->getAnomalies($xyz));
        $link = [...$this->map(1861629), "linkArrows" => []];
        $this->assertSame(["link arrows missing"], $this->mapper->getAnomalies($link));
        $monster = [...$this->map(89631139), "attribute" => NULL, "atk" => NULL];
        $this->assertSame(["monster type or attribute missing", "ATK missing"], $this->mapper->getAnomalies($monster));
    }

    public function testSkillIsDetected(): void
    {
        $this->assertTrue($this->mapper->isSkill(["frameType" => "skill", "type" => "Skill Card"]));
        $this->assertFalse($this->mapper->isSkill(CardTestFixtures::getCards()[0]["en"]));
    }

    public function testYgoResources(): void
    {
        $data = $this->mapper->mapYgoResources(CardTestFixtures::getCards()[0]["ygoresources"]);
        $this->assertSame("Dragon Blanc aux Yeux Bleus", $data["texts"]["fr"]["name"]);
        $this->assertSame([
            ["code" => "LOB-001", "language" => "en", "releaseDate" => "2002-03-08"],
            ["code" => "LOB-F001", "language" => "fr", "releaseDate" => "2002-10-01"],
            ["code" => "LOB-FR001", "language" => "fr", "releaseDate" => NULL],
        ], $data["prints"]);
    }
}
