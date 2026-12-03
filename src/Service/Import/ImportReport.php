<?php

namespace App\Service\Import;

use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;

/**
 * One line per card in the import log file, also shown live in the console when an output is set,
 * and the summary sent at the end of the import
 */
class ImportReport
{
    private const MAX_ERROR_IN_SUMMARY = 20;

    private string $filePath;
    private array $counts = ["added" => 0, "updated" => 0, "removed" => 0];
    private array $errors = [];
    private array $anomalies = [];
    private int $nbPictureNotFound = 0;
    private string $progress = "";
    private float $startedAt;
    private ?OutputInterface $output = NULL;
    private ?int $total = NULL;

    public function __construct(private readonly Filesystem $filesystem, ParameterBagInterface $param)
    {
        $this->filePath = sprintf("%s/%s_import.txt", $param->get("LOG_DIR"), date("Y-m-d"));
        $this->startedAt = microtime(TRUE);
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    /**
     * @param int|null $total max number of processed cards, shown next to the count
     */
    public function setOutput(OutputInterface $output, ?int $total): void
    {
        $this->output = $output;
        $this->total = $total;
    }

    public function log(string $message): void
    {
        $this->appendToFile($message);
        $this->write($message);
    }

    /**
     * Console only, what the import is waiting for
     */
    public function info(string $message): void
    {
        $this->write($message, "fg=gray");
    }

    /**
     * @return string the summary, also written in the log file
     */
    public function finish(): string
    {
        $summary = $this->getSummary();
        $this->appendToFile($summary);
        return $summary;
    }

    /**
     * @param string[] $picturesNotFound not published yet by YGOPRODeck, only counted in the summary
     */
    public function card(bool $isNew, string $name, int $ygoprodeckId, array $changes, array $errors, array $picturesNotFound = []): void
    {
        $this->counts[$isNew ? "added" : "updated"]++;
        $this->log(sprintf("%s %s (%d)%s", $isNew ? "ADDED" : "UPDATED", $name, $ygoprodeckId, empty($changes) ? "" : " " . implode(", ", $changes)));
        foreach ($errors as $error) {
            $this->error(sprintf("%s (%d) %s", $name, $ygoprodeckId, $error));
        }
        foreach ($picturesNotFound as $pictureNotFound) {
            $this->nbPictureNotFound++;
            $this->log(sprintf("NOT_FOUND %s (%d) %s", $name, $ygoprodeckId, $pictureNotFound));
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

    private function appendToFile(string $message): void
    {
        $this->filesystem->appendToFile($this->filePath, sprintf("[%s] %s\n", date("H:i:s"), $message));
    }

    private function write(string $message, ?string $style = NULL): void
    {
        if ($this->output === NULL) {
            return;
        }
        $style ??= match (explode(" ", $message, 2)[0]) {
            "ADDED" => "fg=green",
            "UPDATED" => "fg=yellow",
            "ERROR" => "fg=red",
            "ANOMALY" => "fg=magenta",
            "NOT_FOUND" => "fg=gray",
            default => NULL,
        };
        $message = OutputFormatter::escape($message);
        $this->output->writeln(sprintf("<fg=gray>%s</> %s", $this->getProgress(), $style === NULL ? $message : "<$style>$message</>"));
    }

    /**
     * Elapsed time and processed cards
     */
    private function getProgress(): string
    {
        $nbProcessed = $this->counts["added"] + $this->counts["updated"];
        return sprintf("[%s %s]", gmdate("H:i:s", (int)(microtime(TRUE) - $this->startedAt)), $this->total === NULL ? $nbProcessed : "$nbProcessed/$this->total");
    }

    private function getSummary(): string
    {
        $lines = [
            sprintf("Import done in %ds, memory peak %dM", (int)(microtime(TRUE) - $this->startedAt), memory_get_peak_usage(TRUE) / 1048576),
            sprintf("Cards added: %d, updated: %d, removed: %d", $this->counts["added"], $this->counts["updated"], $this->counts["removed"]),
            $this->progress,
            sprintf("Pictures not found on YGOPRODeck: %d", $this->nbPictureNotFound),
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
