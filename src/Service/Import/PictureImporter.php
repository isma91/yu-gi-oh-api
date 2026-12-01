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
     * Only the files missing on disk are downloaded, a failure leaves the field NULL to retry later
     * @return array{failed: string[], notFound: string[]} errors, a file not found is usually published later by YGOPRODeck
     */
    public function download(CardPicture $cardPicture): array
    {
        $errors = ["failed" => [], "notFound" => []];
        $dir = $this->uploadDir . "/" . $cardPicture->getUuid()->toRfc4122();
        foreach (self::FILE_NAMES as $field => $fileName) {
            $fullName = $fileName . ".jpg";
            if (is_file($dir . "/" . $fullName) === TRUE && filesize($dir . "/" . $fullName) > 0) {
                $cardPicture->{"set" . ucfirst($field)}($fullName);
                continue;
            }
            $url = sprintf(self::URLS[$field], $cardPicture->getIdYGO());
            try {
                $this->filesystem->mkdir($dir);
                $isFound = $this->httpClient->download($url, $dir . "/" . $fullName);
                usleep(self::DELAY_BETWEEN_DOWNLOAD_IN_MICROSECOND);
                $cardPicture->{"set" . ucfirst($field)}($isFound === TRUE ? $fullName : NULL);
                if ($isFound === FALSE) {
                    $errors["notFound"][] = sprintf("picture %d %s: not found %s", $cardPicture->getIdYGO(), $field, $url);
                }
            } catch (RuntimeException $e) {
                $cardPicture->{"set" . ucfirst($field)}(NULL);
                $errors["failed"][] = sprintf("picture %d %s: %s", $cardPicture->getIdYGO(), $field, $e->getMessage());
            }
        }
        return $errors;
    }
}
