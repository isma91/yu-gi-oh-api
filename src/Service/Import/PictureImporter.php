<?php

namespace App\Service\Import;

use App\Entity\CardPicture;
use RuntimeException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;

class PictureImporter
{
    private const DELAY_BETWEEN_DOWNLOAD_IN_MICROSECOND = 150000;
    private const FILE_NAMES = ["picture" => "picture", "pictureSmall" => "picture_small", "artwork" => "artwork"];
    private const EXTENSIONS = ["jpg", "jpeg", "png", "webp"];

    private string $uploadDir;

    public function __construct(
        private readonly HttpClient $httpClient,
        private readonly YgoProDeckClient $ygoProDeckClient,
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
     * @param array{picture: ?string, pictureSmall: ?string, artwork: ?string} $urls
     * @return string[] errors
     */
    public function download(CardPicture $cardPicture, array $urls): array
    {
        $errors = [];
        $dir = $this->uploadDir . "/" . $cardPicture->getUuid()->toRfc4122();
        foreach (self::FILE_NAMES as $field => $fileName) {
            $getter = "get" . ucfirst($field);
            $current = $cardPicture->$getter();
            if ($current !== NULL && $this->filesystem->exists($dir . "/" . $current) === TRUE) {
                continue;
            }
            $url = $urls[$field] ?? NULL;
            try {
                if ($url === NULL || $this->ygoProDeckClient->isImageUrl($url) === FALSE) {
                    throw new RuntimeException("invalid url " . var_export($url, TRUE));
                }
                $extension = strtolower(pathinfo((string)parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
                $fullName = $fileName . "." . (in_array($extension, self::EXTENSIONS, TRUE) ? $extension : "jpg");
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
