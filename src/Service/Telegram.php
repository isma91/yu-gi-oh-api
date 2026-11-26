<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * Class to send message from an already created bot from a Custom Chat room
 */
class Telegram
{
    public const MESSAGE_MAX_LENGTH = 4096;
    public const MAX_PART = 5;
    private const PART_HEADER_LENGTH = 20;
    private const TRUNCATED_SUFFIX = "\n[...] truncated, full message in the log file";
    private const TIMEOUT_IN_SECOND = 10;

    private string $botToken;
    private string $chatId;

    public function __construct(ParameterBagInterface $param)
    {
        $this->botToken = (string)$param->get('TELEGRAM_BOT_TOKEN');
        $this->chatId = (string)$param->get('TELEGRAM_CHAT_ID');
    }

    public function isConfigured(): bool
    {
        return $this->botToken !== "" && $this->chatId !== "";
    }

    /**
     * Long message are sent in several parts, up to MAX_PART to avoid flooding the chat
     * @return bool FALSE when Telegram did not accept one of the parts
     */
    public function sendMessage(string $message): bool
    {
        if ($this->isConfigured() === FALSE || trim($message) === "") {
            return FALSE;
        }
        $parts = $this->split($message);
        $nbPart = count($parts);
        $isSent = TRUE;
        foreach ($parts as $index => $part) {
            $text = $nbPart > 1 ? sprintf("(%d/%d)\n%s", $index + 1, $nbPart, $part) : $part;
            $isSent = $this->_send("sendMessage", [
                "chat_id" => $this->chatId,
                "text" => $text,
                "disable_web_page_preview" => "true",
            ]) && $isSent;
        }
        return $isSent;
    }

    /**
     * @return string[]
     */
    public function split(string $message): array
    {
        $maxLength = self::MESSAGE_MAX_LENGTH - self::PART_HEADER_LENGTH;
        $parts = [];
        $current = "";
        foreach (explode("\n", $message) as $line) {
            foreach (mb_str_split($line, $maxLength) ?: [""] as $chunk) {
                if ($current !== "" && mb_strlen($current) + 1 + mb_strlen($chunk) > $maxLength) {
                    $parts[] = $current;
                    $current = $chunk;
                    continue;
                }
                $current = $current === "" ? $chunk : $current . "\n" . $chunk;
            }
        }
        $parts[] = $current;
        if (count($parts) <= self::MAX_PART) {
            return $parts;
        }
        $parts = array_slice($parts, 0, self::MAX_PART);
        $lastPart = mb_substr($parts[self::MAX_PART - 1], 0, $maxLength - mb_strlen(self::TRUNCATED_SUFFIX));
        $parts[self::MAX_PART - 1] = $lastPart . self::TRUNCATED_SUFFIX;
        return $parts;
    }

    private function _send(string $method, array $data): bool
    {
        $ch = curl_init(sprintf("https://api.telegram.org/bot%s/%s", $this->botToken, $method));
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, self::TIMEOUT_IN_SECOND);
        curl_setopt($ch, CURLOPT_TIMEOUT, self::TIMEOUT_IN_SECOND);
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $result !== FALSE && $httpCode === 200;
    }
}
