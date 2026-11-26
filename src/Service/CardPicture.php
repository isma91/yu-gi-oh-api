<?php

namespace App\Service;

use App\Entity\CardPicture as CardPictureEntity;
use App\Service\Tool\CardPicture\File as CardPictureFileService;

class CardPicture
{
    private CardPictureFileService $cardPictureFileService;

    public function __construct(CardPictureFileService $cardPictureFileService)
    {
        $this->cardPictureFileService = $cardPictureFileService;
    }

    public function getPicture(CardPictureEntity $cardPicture, string $name): string
    {
        $fileNames = [$cardPicture->getPicture(), $cardPicture->getPictureSmall(), $cardPicture->getArtwork()];
        if (in_array($name, $fileNames, TRUE) === FALSE) {
            return $this->cardPictureFileService->getDefaultFilePath();
        }
        return $this->cardPictureFileService->getFilePath("picture", [
            "uuid" => $cardPicture->getUuid()->toRfc4122(),
            "name" => $name,
        ]);
    }
}
