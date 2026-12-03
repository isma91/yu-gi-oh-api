<?php

namespace App\Service\Import;

use DateTime;
use RuntimeException;

/**
 * Small batches with a pause between calls, YGOPRODeck bans the clients which download too much
 */
class YgoProDeckClient
{
    public const PAGE_SIZE = 200;
    private const BASE_URL = "https://db.ygoprodeck.com/api/v7/";
    private const DELAY_BETWEEN_REQUEST_IN_MICROSECOND = 1000000;

    public function __construct(private readonly HttpClient $httpClient)
    {
    }

    /**
     * @return array{version: string, lastUpdate: DateTime}
     */
    public function getDatabaseVersion(): array
    {
        $data = $this->request("checkDBVer.php");
        if (isset($data[0]["database_version"], $data[0]["last_update"]) === FALSE) {
            throw new RuntimeException("Unexpected checkDBVer.php response");
        }
        return [
            "version" => (string)$data[0]["database_version"],
            "lastUpdate" => new DateTime($data[0]["last_update"]),
        ];
    }

    /**
     * English cards sorted by id, the order is stable while the database version does not change
     * @return array{cards: array, remaining: int}
     */
    public function getPage(int $offset): array
    {
        $data = $this->request(sprintf("cardinfo.php?misc=yes&sort=id&num=%d&offset=%d", self::PAGE_SIZE, $offset));
        if (isset($data["data"], $data["meta"]["rows_remaining"]) === FALSE) {
            throw new RuntimeException("Unexpected cardinfo.php page at offset " . $offset);
        }
        return ["cards" => $data["data"], "remaining" => (int)$data["meta"]["rows_remaining"]];
    }

    /**
     * Unknown ids and cards without translation are just missing from the result
     * @param int[] $ids
     */
    public function getCardsByIds(array $ids, string $language): array
    {
        $cards = [];
        foreach (array_chunk(array_values(array_unique($ids)), self::PAGE_SIZE) as $chunk) {
            $url = "cardinfo.php?misc=yes&id=" . implode(",", $chunk) . ($language === "en" ? "" : "&language=" . $language);
            $data = $this->request($url, TRUE);
            $cards = [...$cards, ...($data["data"] ?? [])];
        }
        return $cards;
    }

    public function getSets(): array
    {
        return $this->request("cardsets.php");
    }

    /**
     * @param bool $isNotFoundEmpty YGOPRODeck answers 400 when none of the requested cards exists
     */
    private function request(string $path, bool $isNotFoundEmpty = FALSE): array
    {
        $response = $this->httpClient->get(self::BASE_URL . $path);
        usleep(self::DELAY_BETWEEN_REQUEST_IN_MICROSECOND);
        $statusCode = $response->getStatusCode();
        if ($isNotFoundEmpty === TRUE && ($statusCode === 400 || $statusCode === 404)) {
            return [];
        }
        if ($statusCode !== 200) {
            throw new RuntimeException(sprintf("GET %s returned HTTP %d", $path, $statusCode));
        }
        return json_decode((string)$response->getBody(), TRUE, 512, JSON_THROW_ON_ERROR);
    }
}
