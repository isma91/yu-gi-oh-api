<?php

namespace App\Service\Import;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

class HttpClient
{
    private const MAX_ATTEMPT = 3;
    private const RETRY_DELAY_IN_SECOND = 5;
    private const USER_AGENT = "yu-gi-oh-api-import/2.0";

    private Client $client;

    public function __construct()
    {
        $this->client = new Client([
            "timeout" => 120,
            "connect_timeout" => 15,
            "http_errors" => FALSE,
            "headers" => ["User-Agent" => self::USER_AGENT],
        ]);
    }

    /**
     * Client errors are returned as is, rate limit, server errors and network failures are retried
     */
    public function get(string $url, array $options = []): ResponseInterface
    {
        $lastError = "";
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPT; $attempt++) {
            try {
                $response = $this->client->get($url, $options);
                $statusCode = $response->getStatusCode();
                if ($statusCode < 500 && $statusCode !== 429) {
                    return $response;
                }
                $lastError = "HTTP " . $statusCode;
            } catch (GuzzleException $e) {
                $lastError = $e->getMessage();
            }
            if ($attempt < self::MAX_ATTEMPT) {
                sleep(self::RETRY_DELAY_IN_SECOND * $attempt);
            }
        }
        throw new RuntimeException(sprintf("GET %s failed after %d attempts: %s", $url, self::MAX_ATTEMPT, $lastError));
    }

    /**
     * @return bool FALSE when the file does not exist on the server
     */
    public function download(string $url, string $filePath): bool
    {
        $response = $this->get($url, ["sink" => $filePath]);
        if ($response->getStatusCode() === 200 && filesize($filePath) > 0) {
            return TRUE;
        }
        @unlink($filePath);
        if ($response->getStatusCode() === 404) {
            return FALSE;
        }
        throw new RuntimeException(sprintf("Download %s returned HTTP %d", $url, $response->getStatusCode()));
    }
}
