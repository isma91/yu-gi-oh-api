<?php

namespace App\Tests\Entity;

use App\Entity\CardPicture;
use PHPUnit\Framework\TestCase;

class CardPictureEntityTest extends TestCase
{
    public function testUrlsUseThePictureUuid(): void
    {
        $cardPicture = (new CardPicture())->setIdYGO(89631139)->setPicture("picture.jpg")->setPictureSmall("picture_small.jpg");
        $base = "/card-picture/display/" . $cardPicture->getUuid()->toRfc4122() . "/";
        $this->assertSame($base . "picture.jpg", $cardPicture->getPictureUrl());
        $this->assertSame($base . "picture_small.jpg", $cardPicture->getPictureSmallUrl());
        $this->assertNull($cardPicture->getArtworkUrl());
    }
}
