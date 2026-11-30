<?php

namespace App\Service\Import;

use RuntimeException;

/**
 * Called only for cards never synced, failed or reported by the manifest, never a full crawl
 */
class YgoResourcesClient
{
    private const BASE_URL = "https://db.ygoresources.com/";
    private const DELAY_BETWEEN_REQUEST_IN_MICROSECOND = 500000;
    private const REVISION_HEADER = "X-Cache-Revision";

    private ?int $revision = NULL;

    public function __construct(private readonly HttpClient $httpClient)
    {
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
        $response = $this->httpClient->get(self::BASE_URL . "data/card/" . $konamiId);
        usleep(self::DELAY_BETWEEN_REQUEST_IN_MICROSECOND);
        $this->keepRevision($response->getHeaderLine(self::REVISION_HEADER));
        if ($response->getStatusCode() === 404) {
            return NULL;
        }
        if ($response->getStatusCode() !== 200) {
            throw new RuntimeException(sprintf("YGOResources card %d returned HTTP %d", $konamiId, $response->getStatusCode()));
        }
        $data = json_decode((string)$response->getBody(), TRUE, 512, JSON_THROW_ON_ERROR);
        if (isset($data["cardData"]) === FALSE || is_array($data["cardData"]) === FALSE) {
            throw new RuntimeException("Unexpected YGOResources response for konamiId " . $konamiId);
        }
        return $data["cardData"];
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

    private function keepRevision(string $header): void
    {
        if ($this->revision === NULL && ctype_digit($header) === TRUE) {
            $this->revision = (int)$header;
        }
    }
}
