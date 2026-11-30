<?php

namespace App\Service\Import;

use DateTime;
use RuntimeException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;

class YgoProDeckClient
{
    private const BASE_URL = "https://db.ygoprodeck.com/api/v7/";
    private const IMAGE_HOST = "images.ygoprodeck.com";

    private string $cacheDir;

    public function __construct(
        private readonly HttpClient $httpClient,
        private readonly Filesystem $filesystem,
        ParameterBagInterface $param
    )
    {
        $this->cacheDir = $param->get("VAR_DIR") . "/import/ygoprodeck";
    }

    /**
     * @return array{version: string, lastUpdate: DateTime}
     */
    public function getDatabaseVersion(): array
    {
        $data = $this->httpClient->getJson(self::BASE_URL . "checkDBVer.php");
        if (isset($data[0]["database_version"], $data[0]["last_update"]) === FALSE) {
            throw new RuntimeException("Unexpected checkDBVer.php response");
        }
        return [
            "version" => (string)$data[0]["database_version"],
            "lastUpdate" => new DateTime($data[0]["last_update"]),
        ];
    }

    /**
     * Downloaded once per database version, the next runs read the local copy
     */
    public function getCards(string $version, string $language): array
    {
        $url = self::BASE_URL . "cardinfo.php?misc=yes" . ($language === "en" ? "" : "&language=" . $language);
        $data = $this->getCachedJson($version, "cardinfo_" . $language . ".json", $url);
        if (isset($data["data"]) === FALSE || is_array($data["data"]) === FALSE) {
            throw new RuntimeException("Unexpected cardinfo.php response for language " . $language);
        }
        return $data["data"];
    }

    public function getSets(string $version): array
    {
        return $this->getCachedJson($version, "cardsets.json", self::BASE_URL . "cardsets.php");
    }

    public function isImageUrl(string $url): bool
    {
        return parse_url($url, PHP_URL_SCHEME) === "https" && parse_url($url, PHP_URL_HOST) === self::IMAGE_HOST;
    }

    private function getCachedJson(string $version, string $fileName, string $url): array
    {
        $versionDir = $this->cacheDir . "/" . preg_replace("/[^0-9.]/", "", $version);
        $filePath = $versionDir . "/" . $fileName;
        if ($this->filesystem->exists($filePath) === FALSE) {
            $this->removeOtherVersions($versionDir);
            $this->filesystem->mkdir($versionDir);
            $tmpPath = $filePath . ".tmp";
            if ($this->httpClient->download($url, $tmpPath) === FALSE) {
                throw new RuntimeException("Not found: " . $url);
            }
            json_decode(file_get_contents($tmpPath), TRUE, 512, JSON_THROW_ON_ERROR);
            $this->filesystem->rename($tmpPath, $filePath, TRUE);
        }
        return json_decode(file_get_contents($filePath), TRUE, 512, JSON_THROW_ON_ERROR);
    }

    private function removeOtherVersions(string $versionDir): void
    {
        foreach (glob($this->cacheDir . "/*", GLOB_ONLYDIR) ?: [] as $dir) {
            if ($dir !== $versionDir) {
                $this->filesystem->remove($dir);
            }
        }
    }
}
