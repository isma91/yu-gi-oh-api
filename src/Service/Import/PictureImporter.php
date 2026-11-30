<?php

namespace App\Service\Import;

use App\Entity\CardPicture;
use RuntimeException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;

class PictureImporter
{
    private const DELAY_BETWEEN_DOWNLOAD_IN_MICROSECOND = 250000;
    private const FILE_NAMES = ["picture" => "picture", "pictureSmall" => "picture_small", "artwork" => "artwork"];
    private const URLS = [
        "picture" => "https://images.ygoprodeck.com/images/cards/%d.jpg",
        "pictureSmall" => "https://images.ygoprodeck.com/images/cards_small/%d.jpg",
        "artwork" => "https://images.ygoprodeck.com/images/cards_cropped/%d.jpg",
    ];

    private string $uploadDir;

    public function __construct(
        private readonly HttpClient $httpClient,
        private readonly Filesystem $filesystem,
        ParameterBagInterface $param
    )
    {
        $this->uploadDir = $param->get("CARD_UPLOAD_DIR");
    }

    public static function isComplete(CardPicture $cardPicture): bool
    {
        return $cardPicture->getPicture() !== NULL && $cardPicture->getPictureSmall() !== NULL && $cardPicture->getArtwork() !== NULL;
    }

    /**
     * Only the missing files are downloaded, a failure leaves the field NULL to retry on the next import
     * @return string[] errors
     */
    public function download(CardPicture $cardPicture): array
    {
        $errors = [];
        $dir = $this->uploadDir . "/" . $cardPicture->getUuid()->toRfc4122();
        foreach (self::FILE_NAMES as $field => $fileName) {
            $current = $cardPicture->{"get" . ucfirst($field)}();
            if ($current !== NULL && $this->filesystem->exists($dir . "/" . $current) === TRUE) {
                continue;
            }
            $fullName = $fileName . ".jpg";
            $url = sprintf(self::URLS[$field], $cardPicture->getIdYGO());
            try {
                $this->filesystem->mkdir($dir);
                $isFound = $this->httpClient->download($url, $dir . "/" . $fullName);
                usleep(self::DELAY_BETWEEN_DOWNLOAD_IN_MICROSECOND);
                if ($isFound === FALSE) {
                    throw new RuntimeException("not found " . $url);
                }
                $cardPicture->{"set" . ucfirst($field)}($fullName);
            } catch (RuntimeException $e) {
                $cardPicture->{"set" . ucfirst($field)}(NULL);
                $errors[] = sprintf("picture %d %s: %s", $cardPicture->getIdYGO(), $field, $e->getMessage());
            }
        }
        return $errors;
    }
}
