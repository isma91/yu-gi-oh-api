<?php

namespace App\Command;

use App\Entity\Card;
use App\Entity\CardPicture;
use App\Entity\DatabaseYGO;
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
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Throwable;

#[AsCommand(name: "app:import", description: "Import or update every card from YGOPRODeck and YGOResources")]
class Import extends Command
{
    private const BATCH_SIZE = 50;
    private const MAPPING_VERSION = 3;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly YgoProDeckClient $ygoProDeckClient,
        private readonly YgoResourcesClient $ygoResourcesClient,
        private readonly CardMapper $cardMapper,
        private readonly CardImporter $cardImporter,
        private readonly PictureImporter $pictureImporter,
        private readonly ReferenceResolver $referenceResolver,
        private readonly ImportReport $report,
        private readonly LoggerService $loggerService,
        private readonly TelegramService $telegramService,
        private readonly ParameterBagInterface $param
    )
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption("limit", "l", InputOption::VALUE_REQUIRED, "Max number of new or changed cards to process in this run");
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = $input->getOption("limit");
        if ($limit !== NULL && (ctype_digit((string)$limit) === FALSE || (int)$limit < 1)) {
            $output->writeln("<error>--limit must be a positive integer</error>");
            return Command::INVALID;
        }
        $lock = fopen($this->param->get("VAR_DIR") . "/import.lock", "c");
        if ($lock === FALSE || flock($lock, LOCK_EX | LOCK_NB) === FALSE) {
            $output->writeln("<error>An import is already running</error>");
            return Command::FAILURE;
        }
        $status = Command::SUCCESS;
        try {
            $this->import($output, $limit === NULL ? NULL : (int)$limit);
        } catch (Throwable $e) {
            $status = Command::FAILURE;
            $this->report->error("FATAL " . $e->getMessage());
            $this->loggerService->setIsCron(TRUE)->setException($e)->addErrorExceptionOrTrace();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
        $summary = $this->report->getSummary();
        $this->report->log($summary);
        $output->writeln($summary);
        $output->writeln("Log: " . $this->report->getFilePath());
        $this->sendSummary($summary);
        return $status;
    }

    private function import(OutputInterface $output, ?int $limit): void
    {
        $databaseVersion = $this->ygoProDeckClient->getDatabaseVersion();
        $version = $databaseVersion["version"];
        $this->report->log(sprintf("Start, YGOPRODeck database %s, limit %s", $version, $limit ?? "none"));
        $cardsEn = $this->ygoProDeckClient->getCards($version, "en");
        $cardsFr = [];
        foreach ($this->ygoProDeckClient->getCards($version, "fr") as $cardFr) {
            $cardsFr[(int)$cardFr["id"]] = $cardFr;
        }
        $output->writeln(sprintf("YGOPRODeck %s: %d cards, %d in french", $version, count($cardsEn), count($cardsFr)));
        $this->invalidateYgoResourcesChanges();
        $this->importSets($version);

        [$cards, $byKonamiId, $byYgoprodeckId, $byPictureId, $incompletePictureCardIds] = $this->loadExistingCards();
        $seenCardIds = [];
        $assignedKonamiIds = [];
        $nbProcessed = 0;
        $nbRemaining = 0;
        foreach ($cardsEn as $cardEn) {
            if ($this->cardMapper->isSkill($cardEn) === TRUE) {
                continue;
            }
            $data = $this->cardMapper->mapYgoProDeck($cardEn, $cardsFr[(int)$cardEn["id"]] ?? NULL);
            $hash = hash("sha256", self::MAPPING_VERSION . json_encode($data, JSON_THROW_ON_ERROR));
            $cardId = $this->findCardId($data, $byKonamiId, $byYgoprodeckId, $byPictureId);
            if ($cardId !== NULL) {
                $seenCardIds[$cardId] = TRUE;
            }
            $row = $cardId === NULL ? NULL : $cards[$cardId];
            $isToProcess = $row === NULL || $row["sourceHash"] !== $hash || $row["removedAt"] !== NULL
                || ($data["konamiId"] !== NULL && $row["ygoresourcesSyncedAt"] === NULL)
                || isset($incompletePictureCardIds[$cardId]);
            if ($isToProcess === FALSE) {
                continue;
            }
            $conflict = $this->getIdentifierConflict($data, $cardId, $byKonamiId, $byYgoprodeckId, $assignedKonamiIds);
            if ($conflict !== NULL) {
                $this->report->error(sprintf("%s (%d) skipped: %s", $data["texts"]["en"]["name"], $data["ygoprodeckId"], $conflict));
                continue;
            }
            if ($limit !== NULL && $nbProcessed >= $limit) {
                $nbRemaining++;
                continue;
            }
            $this->processCard($cardId, $data, $hash);
            if ($data["konamiId"] !== NULL) {
                $assignedKonamiIds[$data["konamiId"]] = TRUE;
            }
            $nbProcessed++;
            if ($nbProcessed % self::BATCH_SIZE === 0) {
                $this->flushAndClear();
                $output->writeln(sprintf("%d cards processed", $nbProcessed));
            }
        }
        $this->flushAndClear();
        foreach ($this->referenceResolver->getMissingTranslations() as $missing) {
            $this->report->error($missing);
        }
        $this->report->remaining($nbRemaining);
        if ($nbRemaining === 0) {
            $this->markRemovedCards($cards, $seenCardIds);
        }
        $this->saveDatabaseYGO($nbRemaining === 0 ? $databaseVersion : NULL);
    }

    private function processCard(?int $cardId, array $data, string $hash): void
    {
        $card = $cardId === NULL ? NULL : $this->em->find(Card::class, $cardId);
        $isNew = $card === NULL;
        $card ??= new Card();
        $errors = [];
        $cardData = NULL;
        $isSynced = FALSE;
        if ($data["konamiId"] !== NULL) {
            try {
                $cardData = $this->ygoResourcesClient->getCard($data["konamiId"]);
                $isSynced = TRUE;
            } catch (RuntimeException $e) {
                $errors[] = "YGOResources: " . $e->getMessage();
            }
        }
        $changes = $this->cardImporter->apply($card, $this->cardMapper->mergeYgoResources($data, $cardData));
        $card->setSourceHash($hash)->setYgoresourcesSyncedAt($isSynced === TRUE ? new DateTime() : NULL);
        if ($isNew === TRUE) {
            $this->em->persist($card);
        }
        foreach ($this->cardImporter->applyPictures($card, $data["images"]) as $picture) {
            $errors = [...$errors, ...$this->pictureImporter->download($picture["entity"], $picture["urls"])];
        }
        $this->report->card($isNew, $card->getTranslation("en")?->getName() ?? "?", $data["ygoprodeckId"], $changes, $errors);
    }

    /**
     * konamiId is stable between TCG and OCG, ygoprodeckId can change, picture id is the last resort
     */
    private function findCardId(array $data, array $byKonamiId, array $byYgoprodeckId, array $byPictureId): ?int
    {
        if ($data["konamiId"] !== NULL && isset($byKonamiId[$data["konamiId"]]) === TRUE) {
            return $byKonamiId[$data["konamiId"]];
        }
        if (isset($byYgoprodeckId[$data["ygoprodeckId"]]) === TRUE) {
            return $byYgoprodeckId[$data["ygoprodeckId"]];
        }
        foreach ($data["images"] as $image) {
            if (isset($byPictureId[$image["id"]]) === TRUE) {
                return $byPictureId[$image["id"]];
            }
        }
        return NULL;
    }

    private function getIdentifierConflict(array $data, ?int $cardId, array $byKonamiId, array $byYgoprodeckId, array $assignedKonamiIds): ?string
    {
        $konamiId = $data["konamiId"];
        if ($konamiId !== NULL && (($byKonamiId[$konamiId] ?? $cardId) !== $cardId || ($cardId === NULL && isset($assignedKonamiIds[$konamiId])))) {
            return "konamiId " . $konamiId . " already used by another card";
        }
        if (($byYgoprodeckId[$data["ygoprodeckId"]] ?? $cardId) !== $cardId) {
            return "ygoprodeckId already used by another card";
        }
        return NULL;
    }

    /**
     * @return array{0: array<int, array>, 1: array<int, int>, 2: array<int, int>, 3: array<int, int>, 4: array<int, bool>}
     */
    private function loadExistingCards(): array
    {
        $cards = [];
        $byKonamiId = [];
        $byYgoprodeckId = [];
        $rows = $this->em->createQuery(
            "SELECT c.id, c.konamiId, c.ygoprodeckId, c.sourceHash, c.ygoresourcesSyncedAt, c.removedAt FROM " . Card::class . " c"
        )->getArrayResult();
        foreach ($rows as $row) {
            $cards[$row["id"]] = $row;
            if ($row["konamiId"] !== NULL) {
                $byKonamiId[$row["konamiId"]] = $row["id"];
            }
            $byYgoprodeckId[$row["ygoprodeckId"]] = $row["id"];
        }
        $byPictureId = [];
        $incompletePictureCardIds = [];
        $pictures = $this->em->createQuery(
            "SELECT p.idYGO, IDENTITY(p.card) AS cardId, p.picture, p.pictureSmall, p.artwork FROM " . CardPicture::class . " p"
        )->getArrayResult();
        foreach ($pictures as $picture) {
            $byPictureId[$picture["idYGO"]] = (int)$picture["cardId"];
            if ($picture["picture"] === NULL || $picture["pictureSmall"] === NULL || $picture["artwork"] === NULL) {
                $incompletePictureCardIds[(int)$picture["cardId"]] = TRUE;
            }
        }
        return [$cards, $byKonamiId, $byYgoprodeckId, $byPictureId, $incompletePictureCardIds];
    }

    /**
     * Cards changed on YGOResources since the last import are fetched again
     */
    private function invalidateYgoResourcesChanges(): void
    {
        $databaseYGO = $this->getDatabaseYGO();
        $revision = $databaseYGO?->getYgoresourcesRevision();
        if ($revision === NULL) {
            return;
        }
        try {
            $konamiIds = $this->ygoResourcesClient->getChangedKonamiIds($revision);
        } catch (RuntimeException $e) {
            $this->report->error("YGOResources manifest: " . $e->getMessage());
            return;
        }
        foreach ($konamiIds as $konamiId) {
            $this->ygoResourcesClient->removeFromCache($konamiId);
        }
        foreach (array_chunk($konamiIds, 1000) as $chunk) {
            $this->em->createQuery("UPDATE " . Card::class . " c SET c.ygoresourcesSyncedAt = NULL WHERE c.konamiId IN (:ids)")
                ->setParameter("ids", $chunk)
                ->execute();
        }
        $databaseYGO->setYgoresourcesRevision($this->ygoResourcesClient->getRevision() ?? $revision);
        $this->em->flush();
        $this->report->log(sprintf("YGOResources: %d cards changed since revision %d", count($konamiIds), $revision));
    }

    private function importSets(string $version): void
    {
        $nbChanged = 0;
        foreach ($this->ygoProDeckClient->getSets($version) as $set) {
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

    /**
     * Only after a complete pass, a card not processed yet could still be matched by another identifier
     */
    private function markRemovedCards(array $cards, array $seenCardIds): void
    {
        $removedIds = [];
        foreach ($cards as $id => $row) {
            if ($row["removedAt"] === NULL && isset($seenCardIds[$id]) === FALSE) {
                $removedIds[] = $id;
            }
        }
        foreach (array_chunk($removedIds, 1000) as $chunk) {
            $this->em->createQuery("UPDATE " . Card::class . " c SET c.removedAt = :now WHERE c.id IN (:ids)")
                ->setParameter("now", new DateTime())
                ->setParameter("ids", $chunk)
                ->execute();
        }
        if (empty($removedIds) === FALSE) {
            $this->report->log("REMOVED card ids " . implode(", ", $removedIds));
        }
        $this->report->removed(count($removedIds));
    }

    /**
     * The YGOPRODeck version is saved only when every card is up to date
     */
    private function saveDatabaseYGO(?array $databaseVersion): void
    {
        $databaseYGO = $this->getDatabaseYGO();
        if ($databaseYGO === NULL) {
            if ($databaseVersion === NULL && $this->ygoResourcesClient->getRevision() === NULL) {
                return;
            }
            $databaseYGO = new DatabaseYGO();
            $this->em->persist($databaseYGO);
        }
        if ($databaseVersion !== NULL) {
            $databaseYGO->setDatabaseVersion($databaseVersion["version"])->setLastUpdate($databaseVersion["lastUpdate"]);
        }
        if ($databaseYGO->getYgoresourcesRevision() === NULL) {
            $databaseYGO->setYgoresourcesRevision($this->ygoResourcesClient->getRevision());
        }
        $this->em->flush();
    }

    private function getDatabaseYGO(): ?DatabaseYGO
    {
        return $this->em->getRepository(DatabaseYGO::class)->findOneBy([], ["id" => "DESC"]);
    }

    private function flushAndClear(): void
    {
        $this->em->flush();
        $this->em->clear();
        $this->referenceResolver->clear();
    }

    private function sendSummary(string $summary): void
    {
        $isEnabled = strtoupper((string)$this->param->get("SEND_LOG_TO_TELEGRAM")) === "TRUE";
        if ($isEnabled === TRUE && $this->param->get("APP_ENV") === "prod") {
            $this->telegramService->sendMessage("[yu-gi-oh-api] " . $summary);
        }
    }
}
