<?php

namespace App\Service\Import;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;

/**
 * One line per card in the import log file, and the summary sent at the end of the import
 */
class ImportReport
{
    private const MAX_ERROR_IN_SUMMARY = 20;

    private string $filePath;
    private array $counts = ["added" => 0, "updated" => 0, "removed" => 0];
    private array $errors = [];
    private array $anomalies = [];
    private string $progress = "";
    private float $startedAt;

    public function __construct(private readonly Filesystem $filesystem, ParameterBagInterface $param)
    {
        $this->filePath = sprintf("%s/%s_import.txt", $param->get("LOG_DIR"), date("Y-m-d"));
        $this->startedAt = microtime(TRUE);
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    public function log(string $message): void
    {
        $this->filesystem->appendToFile($this->filePath, sprintf("[%s] %s\n", date("H:i:s"), $message));
    }

    public function card(bool $isNew, string $name, int $ygoprodeckId, array $changes, array $errors): void
    {
        $this->counts[$isNew ? "added" : "updated"]++;
        $this->log(sprintf("%s %s (%d)%s", $isNew ? "ADDED" : "UPDATED", $name, $ygoprodeckId, empty($changes) ? "" : " " . implode(", ", $changes)));
        foreach ($errors as $error) {
            $this->error(sprintf("%s (%d) %s", $name, $ygoprodeckId, $error));
        }
    }

    public function removed(int $nb): void
    {
        $this->counts["removed"] += $nb;
    }

    public function progress(string $progress): void
    {
        $this->progress = $progress;
        $this->log($progress);
    }

    /**
     * Data missing while the kind of card says it should exist, reported but not retried
     */
    public function anomaly(string $name, int $ygoprodeckId, array $anomalies): void
    {
        $message = sprintf("%s (%d) %s", $name, $ygoprodeckId, implode(", ", $anomalies));
        $this->anomalies[] = $message;
        $this->log("ANOMALY " . $message);
    }

    public function error(string $message): void
    {
        $this->errors[] = $message;
        $this->log("ERROR " . $message);
    }

    public function hasError(): bool
    {
        return empty($this->errors) === FALSE;
    }

    public function getSummary(): string
    {
        $lines = [
            sprintf("Import done in %ds", (int)(microtime(TRUE) - $this->startedAt)),
            sprintf("Cards added: %d, updated: %d, removed: %d", $this->counts["added"], $this->counts["updated"], $this->counts["removed"]),
            $this->progress,
        ];
        foreach (["Errors" => $this->errors, "Anomalies" => $this->anomalies] as $title => $messages) {
            $lines[] = sprintf("%s: %d", $title, count($messages));
            foreach (array_slice($messages, 0, self::MAX_ERROR_IN_SUMMARY) as $message) {
                $lines[] = "- " . $message;
            }
            if (count($messages) > self::MAX_ERROR_IN_SUMMARY) {
                $lines[] = sprintf("- ... %d more in %s", count($messages) - self::MAX_ERROR_IN_SUMMARY, basename($this->filePath));
            }
        }
        return implode("\n", $lines);
    }
}
