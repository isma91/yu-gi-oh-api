<?php

namespace App\Command;

use App\Entity\Card;
use App\Entity\CardImportState;
use App\Entity\DatabaseYGO;
use App\Repository\CardImportStateRepository;
use App\Service\Import\CardImporter;
use App\Service\Import\CardMapper;
use App\Service\Import\ImportReport;
use App\Service\Import\PictureImporter;
use App\Service\Import\ReferenceResolver;
use App\Service\Import\YgoProDeckClient;
use App\Service\Import\YgoResourcesClient;
use App\Service\Logger as LoggerService;
use App\Service\Telegram as TelegramService;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;
use Symfony\Bridge\Doctrine\Middleware\Debug\DebugDataHolder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Throwable;

/**
 * 1. When YGOPRODeck has a new version, read it page by page and process the cards whose hash changed,
 *    the position is saved so the next run goes on, the cards not seen in a complete pass are removed.
 * 2. Then retry the cards with a technical failure or not synced with YGOResources.
 * One import at a time with a MariaDB lock, released by the server when the connection closes, even after a crash.
 */
#[AsCommand(name: "app:import", description: "Import or update the cards from YGOPRODeck and YGOResources")]
class Import extends Command
{
    private const MAPPING_VERSION = 1;
    private const MEMORY_LIMIT = "512M";
    private const FAILURE_YGORESOURCES = "ygoresources";
    private const FAILURE_PICTURE = "picture";
    private const FAILURE_PICTURE_NOT_FOUND = "picture_not_found";
    private const PICTURE_NOT_FOUND_RETRY_DAYS = 7;

    private array $assignedKonamiIds = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CardImportStateRepository $cardImportStateRepository,
        private readonly YgoProDeckClient $ygoProDeckClient,
        private readonly YgoResourcesClient $ygoResourcesClient,
        private readonly CardMapper $cardMapper,
        private readonly CardImporter $cardImporter,
        private readonly PictureImporter $pictureImporter,
        private readonly ReferenceResolver $referenceResolver,
        private readonly ImportReport $report,
        private readonly LoggerService $loggerService,
        private readonly TelegramService $telegramService,
        private readonly ParameterBagInterface $param,
        #[Autowire(service: "doctrine.debug_data_holder")]
        private readonly ?DebugDataHolder $debugDataHolder = NULL
    )
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption("limit", "l", InputOption::VALUE_REQUIRED, "Max number of new, changed or retried cards in this run");
        $this->addOption("summary-only", "s", InputOption::VALUE_NONE, "Only show the summary at the end, --quiet shows nothing");
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        ini_set("memory_limit", self::MEMORY_LIMIT);
        $limit = $input->getOption("limit");
        if ($limit !== NULL && (ctype_digit((string)$limit) === FALSE || (int)$limit < 1)) {
            $output->writeln("<error>--limit must be a positive integer</error>");
            return Command::INVALID;
        }
        $connection = $this->em->getConnection();
        if ((int)$connection->fetchOne("SELECT GET_LOCK(CONCAT(DATABASE(), '.import'), 0)") !== 1) {
            $output->writeln("<error>An import is already running</error>");
            return Command::FAILURE;
        }
        if ($input->getOption("summary-only") === FALSE) {
            $this->report->setOutput($output, $limit === NULL ? NULL : (int)$limit);
        }
        $status = Command::SUCCESS;
        try {
            $this->import($limit === NULL ? PHP_INT_MAX : (int)$limit);
        } catch (Throwable $e) {
            $status = Command::FAILURE;
            $this->report->error("FATAL " . $e->getMessage());
            $this->loggerService->setIsCron(TRUE)->setException($e)->addErrorExceptionOrTrace();
        } finally {
            $connection->executeQuery("DO RELEASE_LOCK(CONCAT(DATABASE(), '.import'))");
        }
        $summary = $this->report->finish();
        $output->writeln(["", OutputFormatter::escape($summary)]);
        $output->writeln("Log: " . $this->report->getFilePath());
        $this->sendSummary($summary);
        return $status;
    }

    private function import(int $budget): void
    {
        $this->report->info("Checking YGOPRODeck database version");
        $databaseVersion = $this->ygoProDeckClient->getDatabaseVersion();
        $this->invalidateYgoResourcesChanges();
        if ($this->getDatabaseYGO()->getDatabaseVersion() !== $databaseVersion["version"]) {
            $budget = $this->syncYgoProDeck($databaseVersion, $budget);
        } else {
            $this->report->progress(sprintf("YGOPRODeck %s already imported", $databaseVersion["version"]));
        }
        if ($budget > 0) {
            $this->retryPending($budget);
        }
        foreach ($this->referenceResolver->getMissingTranslations() as $missing) {
            $this->report->error($missing);
        }
        $databaseYGO = $this->getDatabaseYGO();
        if ($databaseYGO->getYgoresourcesRevision() === NULL && $this->ygoResourcesClient->getRevision() !== NULL) {
            $databaseYGO->setYgoresourcesRevision($this->ygoResourcesClient->getRevision());
            $this->em->flush();
        }
    }

    /**
     * @return int budget left
     */
    private function syncYgoProDeck(array $databaseVersion, int $budget): int
    {
        $version = $databaseVersion["version"];
        if ($this->getDatabaseYGO()->getSyncingVersion() !== $version) {
            $this->getDatabaseYGO()->setSyncingVersion($version)->setSyncOffset(0);
            $this->em->flush();
            $this->importSets();
        }
        $offset = $this->getDatabaseYGO()->getSyncOffset();
        do {
            $this->report->info(sprintf("Fetching YGOPRODeck cards from offset %d", $offset));
            $page = $this->ygoProDeckClient->getPage($offset);
            [$budget, $nbRead] = $this->processPage($page["cards"], $version, $budget);
            $offset += $nbRead;
            $remaining = $page["remaining"] + count($page["cards"]) - $nbRead;
            $this->flushAndClear();
            $this->getDatabaseYGO()->setSyncOffset($offset);
            $this->em->flush();
            $this->report->progress(sprintf("YGOPRODeck %s: %d cards read, %d left, memory %dM", $version, $offset, $remaining, memory_get_usage(TRUE) / 1048576));
        } while ($remaining > 0 && $budget > 0);
        if ($remaining > 0) {
            return 0;
        }
        $removedIds = $this->cardImportStateRepository->markRemovedNotSeen($version);
        if (empty($removedIds) === FALSE) {
            $this->report->log("REMOVED card ids " . implode(", ", $removedIds));
        }
        $this->report->removed(count($removedIds));
        $this->getDatabaseYGO()
            ->setDatabaseVersion($version)
            ->setLastUpdate($databaseVersion["lastUpdate"])
            ->setSyncingVersion(NULL)
            ->setSyncOffset(0);
        $this->em->flush();
        return $budget;
    }

    /**
     * @return array{0: int, 1: int} budget left and number of cards read, less than the page when the budget is spent
     */
    private function processPage(array $cardsEn, string $version, int $budget): array
    {
        $cards = array_filter($cardsEn, fn(array $card) => $this->cardMapper->isSkill($card) === FALSE);
        $this->report->info(sprintf("Fetching the French texts of %d cards", count($cards)));
        $cardsFr = [];
        foreach ($this->ygoProDeckClient->getCardsByIds(array_column($cards, "id"), "fr") as $cardFr) {
            $cardsFr[(int)$cardFr["id"]] = $cardFr;
        }
        $mapped = [];
        foreach ($cards as $index => $cardEn) {
            $mapped[$index] = $this->cardMapper->mapYgoProDeck($cardEn, $cardsFr[(int)$cardEn["id"]] ?? NULL);
        }
        $existing = $this->cardImportStateRepository->findForPage(
            array_values(array_filter(array_column($mapped, "konamiId"))),
            array_column($mapped, "ygoprodeckId"),
            array_merge([], ...array_column($mapped, "pictureIds"))
        );
        $seenCardIds = [];
        $nbRead = 0;
        foreach ($cardsEn as $index => $cardEn) {
            $data = $mapped[$index] ?? NULL;
            if ($data !== NULL) {
                $hash = hash("sha256", self::MAPPING_VERSION . json_encode($data, JSON_THROW_ON_ERROR));
                $cardId = $this->findCardId($data, $existing);
                $row = $cardId === NULL ? NULL : $existing["cards"][$cardId];
                if ($row !== NULL && $row["sourceHash"] === $hash && $row["removedAt"] === NULL) {
                    $seenCardIds[] = $cardId;
                } elseif ($budget === 0) {
                    break;
                } else {
                    $conflict = $this->getIdentifierConflict($data, $cardId, $existing["cards"]);
                    if ($conflict === NULL) {
                        $this->processCard($cardId, $data, $hash, $version);
                        $budget--;
                    } else {
                        $this->report->error(sprintf("%s (%d) skipped: %s", $data["texts"]["en"]["name"], $data["ygoprodeckId"], $conflict));
                    }
                }
            }
            $nbRead++;
        }
        $this->cardImportStateRepository->markSeen($seenCardIds, $version);
        return [$budget, $nbRead];
    }

    private function processCard(?int $cardId, array $data, string $hash, string $version): void
    {
        $card = $cardId === NULL ? NULL : $this->em->find(Card::class, $cardId);
        $isNew = $card === NULL;
        $card ??= new Card();
        $changes = $this->cardImporter->applyYgoProDeck($card, $data);
        $state = $isNew === TRUE ? NULL : $this->cardImportStateRepository->findOneBy(["card" => $card]);
        if ($state === NULL) {
            $this->em->persist($card);
            $state = (new CardImportState())->setCard($card);
            $this->em->persist($state);
        }
        $state->setSourceHash($hash)->setSeenInVersion($version);
        if ($data["konamiId"] !== NULL) {
            $this->assignedKonamiIds[$data["konamiId"]] = TRUE;
        }
        [$syncChanges, $errors, $picturesNotFound] = $this->syncCard($card, $state, $state->getYgoresourcesSyncedAt() === NULL, $data["pictureIds"]);
        $anomalies = $this->cardMapper->getAnomalies($data);
        if (empty($anomalies) === FALSE) {
            $this->report->anomaly($data["texts"]["en"]["name"] ?? "?", $data["ygoprodeckId"], $anomalies);
        }
        $this->report->card($isNew, $data["texts"]["en"]["name"] ?? "?", $data["ygoprodeckId"], [...$changes, ...$syncChanges], $errors, $picturesNotFound);
    }

    /**
     * YGOResources and pictures, each failure is kept in the state to be retried on the next run
     * @param int[]|null $pictureIds NULL to only retry the pictures already known
     * @return array{0: string[], 1: string[], 2: string[]} changes, errors and pictures not found
     */
    private function syncCard(Card $card, CardImportState $state, bool $isYgoResourcesNeeded, ?array $pictureIds): array
    {
        $changes = [];
        $errors = [];
        $failures = [];
        if ($card->getKonamiId() !== NULL && $isYgoResourcesNeeded === TRUE) {
            try {
                $cardData = $this->ygoResourcesClient->getCard($card->getKonamiId());
                if ($cardData !== NULL) {
                    $changes = $this->cardImporter->applyYgoResources($card, $this->cardMapper->mapYgoResources($cardData));
                }
                $state->setYgoresourcesSyncedAt(new DateTime());
            } catch (RuntimeException $e) {
                $failures[] = self::FAILURE_YGORESOURCES;
                $errors[] = "YGOResources: " . $e->getMessage();
            }
        }
        $pictures = $pictureIds === NULL
            ? array_filter($card->getPictures()->toArray(), fn($picture) => PictureImporter::isComplete($picture) === FALSE)
            : $this->cardImporter->applyPictures($card, $pictureIds);
        $failed = [];
        $notFound = [];
        foreach ($pictures as $picture) {
            $pictureErrors = $this->pictureImporter->download($picture);
            $failed = [...$failed, ...$pictureErrors["failed"]];
            $notFound = [...$notFound, ...$pictureErrors["notFound"]];
        }
        if (empty($failed) === FALSE) {
            $failures[] = self::FAILURE_PICTURE;
        } elseif (empty($notFound) === FALSE) {
            $failures[] = self::FAILURE_PICTURE_NOT_FOUND;
        }
        $state->setFailures($failures);
        return [$changes, [...$errors, ...$failed], $notFound];
    }

    /**
     * Cards with a failure or never synced with YGOResources, without any YGOPRODeck call
     */
    private function retryPending(int $budget): void
    {
        $pending = $this->cardImportStateRepository->findPending(
            min($budget, 1000),
            [self::FAILURE_PICTURE_NOT_FOUND],
            new DateTime(sprintf("-%d days", self::PICTURE_NOT_FOUND_RETRY_DAYS))
        );
        if (empty($pending) === FALSE) {
            $this->report->info(sprintf("Retrying %d cards with a failure or not synced with YGOResources", count($pending)));
        }
        foreach ($pending as $index => ["cardId" => $cardId]) {
            $card = $this->em->find(Card::class, $cardId);
            $state = $this->cardImportStateRepository->findOneBy(["card" => $card]);
            $isYgoResourcesNeeded = $state->getYgoresourcesSyncedAt() === NULL || in_array(self::FAILURE_YGORESOURCES, $state->getFailures(), TRUE);
            [$changes, $errors, $picturesNotFound] = $this->syncCard($card, $state, $isYgoResourcesNeeded, NULL);
            $state->setUpdatedAt(new DateTime());
            $this->report->card(FALSE, $card->getTranslation("en")?->getName() ?? "?", $card->getYgoprodeckId(), ["retry", ...$changes], $errors, $picturesNotFound);
            if (($index + 1) % 50 === 0) {
                $this->flushAndClear();
            }
        }
        $this->flushAndClear();
        if (empty($pending) === FALSE) {
            $this->report->log(sprintf("Retried cards: %d", count($pending)));
        }
    }

    /**
     * konamiId is stable between TCG and OCG, ygoprodeckId can change, picture id is the last resort
     */
    private function findCardId(array $data, array $existing): ?int
    {
        foreach (["konamiId", "ygoprodeckId"] as $key) {
            foreach ($existing["cards"] as $id => $row) {
                if ($data[$key] !== NULL && $row[$key] === $data[$key]) {
                    return $id;
                }
            }
        }
        foreach ($data["pictureIds"] as $pictureId) {
            if (isset($existing["byPictureId"][$pictureId]) === TRUE) {
                return $existing["byPictureId"][$pictureId];
            }
        }
        return NULL;
    }

    private function getIdentifierConflict(array $data, ?int $cardId, array $cards): ?string
    {
        foreach ($cards as $id => $row) {
            if ($id === $cardId) {
                continue;
            }
            if ($data["konamiId"] !== NULL && $row["konamiId"] === $data["konamiId"]) {
                return "konamiId " . $data["konamiId"] . " already used by another card";
            }
            if ($row["ygoprodeckId"] === $data["ygoprodeckId"]) {
                return "ygoprodeckId already used by another card";
            }
        }
        if ($cardId === NULL && $data["konamiId"] !== NULL && isset($this->assignedKonamiIds[$data["konamiId"]]) === TRUE) {
            return "konamiId " . $data["konamiId"] . " already imported in this run";
        }
        return NULL;
    }

    /**
     * Cards changed on YGOResources since the last import are synced again
     */
    private function invalidateYgoResourcesChanges(): void
    {
        $databaseYGO = $this->getDatabaseYGO();
        $revision = $databaseYGO->getYgoresourcesRevision();
        if ($revision === NULL) {
            return;
        }
        $this->report->info("Checking YGOResources changes since revision " . $revision);
        try {
            $konamiIds = $this->ygoResourcesClient->getChangedKonamiIds($revision);
        } catch (RuntimeException $e) {
            $this->report->error("YGOResources manifest: " . $e->getMessage());
            return;
        }
        $this->cardImportStateRepository->invalidateYgoResources($konamiIds);
        $databaseYGO->setYgoresourcesRevision($this->ygoResourcesClient->getRevision() ?? $revision);
        $this->em->flush();
        $this->report->log(sprintf("YGOResources: %d cards changed since revision %d", count($konamiIds), $revision));
    }

    private function importSets(): void
    {
        $this->report->info("Importing the sets");
        $nbChanged = 0;
        foreach ($this->ygoProDeckClient->getSets() as $set) {
            $name = trim((string)($set["set_name"] ?? ""));
            $code = trim((string)($set["set_code"] ?? ""));
            if ($name === "" || $code === "") {
                continue;
            }
            $releaseDate = isset($set["tcg_date"]) && preg_match("/^\d{4}-\d{2}-\d{2}$/", $set["tcg_date"]) === 1 ? $set["tcg_date"] : NULL;
            $nbCard = isset($set["num_of_cards"]) ? (int)$set["num_of_cards"] : NULL;
            if ($this->referenceResolver->upsertSet($name, $code, $nbCard, $releaseDate) === TRUE) {
                $nbChanged++;
            }
        }
        $this->flushAndClear();
        $this->report->log(sprintf("Sets created or updated: %d", $nbChanged));
    }

    private function getDatabaseYGO(): DatabaseYGO
    {
        $databaseYGO = $this->em->getRepository(DatabaseYGO::class)->findOneBy([], ["id" => "DESC"]);
        if ($databaseYGO === NULL) {
            $databaseYGO = new DatabaseYGO();
            $this->em->persist($databaseYGO);
            $this->em->flush();
        }
        return $databaseYGO;
    }

    /**
     * In debug mode Doctrine keeps every query with its backtrace for the profiler, nothing reads it here
     */
    private function flushAndClear(): void
    {
        $this->em->flush();
        $this->em->clear();
        $this->referenceResolver->clear();
        $this->debugDataHolder?->reset();
    }

    private function sendSummary(string $summary): void
    {
        $isEnabled = strtoupper((string)$this->param->get("SEND_LOG_TO_TELEGRAM")) === "TRUE";
        if ($isEnabled === TRUE && $this->param->get("APP_ENV") === "prod") {
            $this->telegramService->sendMessage("[yu-gi-oh-api] " . $summary);
        }
    }
}
