<?php

namespace App\Service\Import;

use RuntimeException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;

/**
 * No full crawl allowed: every card is cached locally, the manifest tells which cached cards are outdated
 */
class YgoResourcesClient
{
    private const BASE_URL = "https://db.ygoresources.com/";
    private const DELAY_BETWEEN_REQUEST_IN_MICROSECOND = 500000;
    private const REVISION_HEADER = "X-Cache-Revision";

    private string $cacheDir;
    private ?int $revision = NULL;

    public function __construct(
        private readonly HttpClient $httpClient,
        private readonly Filesystem $filesystem,
        ParameterBagInterface $param
    )
    {
        $this->cacheDir = $param->get("VAR_DIR") . "/import/ygoresources/card";
    }

    /**
     * First revision seen during this run, the data fetched afterward can only be newer
     */
    public function getRevision(): ?int
    {
        return $this->revision;
    }

    /**
     * @return array|null cardData by language, NULL when the card is unknown by YGOResources
     */
    public function getCard(int $konamiId): ?array
    {
        $filePath = $this->getCacheFilePath($konamiId);
        if ($this->filesystem->exists($filePath) === TRUE) {
            return json_decode(file_get_contents($filePath), TRUE, 512, JSON_THROW_ON_ERROR);
        }
        $response = $this->httpClient->get(self::BASE_URL . "data/card/" . $konamiId);
        usleep(self::DELAY_BETWEEN_REQUEST_IN_MICROSECOND);
        $this->keepRevision($response->getHeaderLine(self::REVISION_HEADER));
        $cardData = NULL;
        if ($response->getStatusCode() === 200) {
            $data = json_decode((string)$response->getBody(), TRUE, 512, JSON_THROW_ON_ERROR);
            if (isset($data["cardData"]) === FALSE || is_array($data["cardData"]) === FALSE) {
                throw new RuntimeException("Unexpected YGOResources response for konamiId " . $konamiId);
            }
            $cardData = $data["cardData"];
        }
        $this->filesystem->dumpFile($filePath, json_encode($cardData, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        return $cardData;
    }

    /**
     * @return int[] konamiId of the cards changed since the revision
     */
    public function getChangedKonamiIds(int $revision): array
    {
        $response = $this->httpClient->get(self::BASE_URL . "manifest/" . $revision);
        if ($response->getStatusCode() !== 200) {
            throw new RuntimeException(sprintf("YGOResources manifest %d returned HTTP %d", $revision, $response->getStatusCode()));
        }
        $this->keepRevision($response->getHeaderLine(self::REVISION_HEADER));
        $data = json_decode((string)$response->getBody(), TRUE, 512, JSON_THROW_ON_ERROR);
        return array_map("intval", array_keys($data["data"]["card"] ?? []));
    }

    public function removeFromCache(int $konamiId): void
    {
        $this->filesystem->remove($this->getCacheFilePath($konamiId));
    }

    private function getCacheFilePath(int $konamiId): string
    {
        return $this->cacheDir . "/" . $konamiId . ".json";
    }

    private function keepRevision(string $header): void
    {
        if ($this->revision === NULL && ctype_digit($header) === TRUE) {
            $this->revision = (int)$header;
        }
    }
}
