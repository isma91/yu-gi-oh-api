<?php

namespace App\Tests\Service;

use App\Service\Logger;
use App\Service\Telegram;
use App\Service\VarDump;
use Exception;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\RequestStack;

class LoggerServiceTest extends TestCase
{
    private string $logDir;

    protected function setUp(): void
    {
        $this->logDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid("logger_test_", TRUE);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->logDir);
    }

    private function createLogger(): Logger
    {
        $param = new ParameterBag([
            "LOG_DIR" => $this->logDir,
            "APP_ENV" => "test",
            "SEND_LOG_TO_TELEGRAM" => "FALSE",
            "TELEGRAM_BOT_TOKEN" => "",
            "TELEGRAM_CHAT_ID" => "",
            "kernel.project_dir" => dirname(__DIR__, 2),
        ]);
        return new Logger($param, new Filesystem(), new VarDump(), new Telegram($param), new RequestStack());
    }

    private function getLogFilePath(string $level, bool $isCron = FALSE): string
    {
        $fileName = sprintf("%s%s_%s.txt", date("Y-m-d"), $isCron === TRUE ? "_cron" : "", $level);
        return $this->logDir . DIRECTORY_SEPARATOR . $fileName;
    }

    public function testLevelDoesNotLeakIntoNextLog(): void
    {
        $logger = $this->createLogger();
        $logger->setLevel(Logger::INFO)->setIsCron(TRUE)->addLog("first info");
        $logger->setException(new Exception("real error"))->addErrorExceptionOrTrace();

        $this->assertStringContainsString("first info", file_get_contents($this->getLogFilePath(Logger::INFO, TRUE)));
        $this->assertStringContainsString("real error", file_get_contents($this->getLogFilePath(Logger::ERROR)));
    }

    public function testExceptionDoesNotLeakIntoNextLog(): void
    {
        $logger = $this->createLogger();
        $logger->setException(new Exception("old error"))->addLog("first");
        $logger->setLevel(Logger::WARNING)->addLog("second");

        $this->assertStringNotContainsString("old error", file_get_contents($this->getLogFilePath(Logger::WARNING)));
    }

    public function testLogsAreAppended(): void
    {
        $logger = $this->createLogger();
        $logger->addLog("first");
        $logger->addLog("second");

        $content = file_get_contents($this->getLogFilePath(Logger::ERROR));
        $this->assertLessThan(strpos($content, "second"), strpos($content, "first"));
    }

    public function testTraceHasFileLineAndNamedArguments(): void
    {
        $logger = $this->createLogger();
        $this->logFromMethod($logger, "Dark Magician", ["password" => "hunter2", "level" => 7]);

        $content = file_get_contents($this->getLogFilePath(Logger::ERROR));
        $this->assertMatchesRegularExpression('#tests/Service/LoggerServiceTest\.php:\d+ #', $content);
        $this->assertStringContainsString('App\Tests\Service\LoggerServiceTest->logFromMethod(', $content);
        $this->assertStringContainsString('cardName: "Dark Magician"', $content);
        $this->assertStringContainsString('level: 7', $content);
        $this->assertStringNotContainsString("hunter2", $content);
        $this->assertStringContainsString('Exception: Exception "boom" (code 0) at tests/Service/LoggerServiceTest.php', $content);
        $this->assertStringContainsString('Caused by: RuntimeException "root cause"', $content);
    }

    private function logFromMethod(Logger $logger, string $cardName, array $parameter): void
    {
        $logger->setException(new Exception("boom", 0, new \RuntimeException("root cause")))->addErrorExceptionOrTrace();
    }

    public function testPasswordIsMasked(): void
    {
        $dump = (new VarDump())->varDump(["username" => "isma", "password" => "secret123", "newPassword" => "abc"]);

        $this->assertStringContainsString("isma", $dump);
        $this->assertStringNotContainsString("secret123", $dump);
        $this->assertStringNotContainsString('"abc"', $dump);
    }

    public function testTelegramShortMessageIsSentInOnePart(): void
    {
        $telegram = new Telegram(new ParameterBag(["TELEGRAM_BOT_TOKEN" => "", "TELEGRAM_CHAT_ID" => ""]));

        $this->assertSame(["short\nmessage"], $telegram->split("short\nmessage"));
        $this->assertFalse($telegram->isConfigured());
        $this->assertFalse($telegram->sendMessage("not configured"));
    }

    public function testTelegramLongMessageIsSplitOnLines(): void
    {
        $telegram = new Telegram(new ParameterBag(["TELEGRAM_BOT_TOKEN" => "", "TELEGRAM_CHAT_ID" => ""]));
        $line = str_repeat("é", 99);
        $message = implode("\n", array_fill(0, 100, $line));

        $parts = $telegram->split($message);

        $this->assertCount(3, $parts);
        $this->assertSame($message, implode("\n", $parts));
        foreach ($parts as $part) {
            $this->assertLessThanOrEqual(Telegram::MESSAGE_MAX_LENGTH - 20, mb_strlen($part));
            $this->assertStringStartsWith($line, $part);
        }
    }

    public function testTelegramHugeMessageIsCappedAndTruncated(): void
    {
        $telegram = new Telegram(new ParameterBag(["TELEGRAM_BOT_TOKEN" => "", "TELEGRAM_CHAT_ID" => ""]));

        $parts = $telegram->split(str_repeat("a", 100000));

        $this->assertCount(Telegram::MAX_PART, $parts);
        $this->assertStringEndsWith("full message in the log file", $parts[Telegram::MAX_PART - 1]);
        $this->assertLessThanOrEqual(Telegram::MESSAGE_MAX_LENGTH - 20, mb_strlen($parts[Telegram::MAX_PART - 1]));
    }
}
