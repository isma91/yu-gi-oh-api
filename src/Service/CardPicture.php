<?php

namespace App\Service;

use App\Service\Tool\CardPicture\File as CardPictureFileService;

class CardPicture
{
    private const FILE_NAME_PATTERN = "/^(picture|picture_small|artwork)\\.(jpg|jpeg|png|webp)$/";

    private CardPictureFileService $cardPictureFileService;

    public function __construct(CardPictureFileService $cardPictureFileService)
    {
        $this->cardPictureFileService = $cardPictureFileService;
    }

    /**
     * Files are stored by CardPicture uuid with fixed names, no database needed to serve them
     */
    public function getPicture(string $uuid, string $name): string
    {
        if (preg_match(self::FILE_NAME_PATTERN, $name) !== 1) {
            return $this->cardPictureFileService->getDefaultFilePath();
        }
        return $this->cardPictureFileService->getFilePath("picture", [
            "uuid" => $uuid,
            "name" => $name,
        ]);
    }
}
