<?php

namespace App\Service;

use ReflectionFunction;
use ReflectionMethod;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;
use App\Service\VarDump as VarDumpService;
use App\Service\Telegram as TelegramService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final class Logger
{
    public const ERROR = "error";
    public const WARNING = "warning";
    public const INFO = "info";
    public const EMAIL = "info_email";
    public const DEBUG = "debug";
    private const LEVELS = [self::ERROR, self::WARNING, self::INFO, self::EMAIL, self::DEBUG];
    private const TELEGRAM_LEVELS = [self::ERROR, self::WARNING];
    private const TRACE_BYPASS_EXCEPTIONS = [NotFoundHttpException::class, MethodNotAllowedHttpException::class];
    private const LIMIT_LOG_FILE_IN_MO = 10;

    private ?Throwable $exception = NULL;
    private string $level = self::ERROR;
    private bool $isCron = FALSE;
    private bool $isSendToTelegram;
    private string $projectDir;

    public function __construct(
        private readonly ParameterBagInterface $param,
        private readonly Filesystem $filesystem,
        private readonly VarDumpService $varDumpService,
        private readonly TelegramService $telegramService,
        private readonly RequestStack $requestStack
    )
    {
        $this->isSendToTelegram = strtoupper((string)$param->get("SEND_LOG_TO_TELEGRAM")) === "TRUE";
        $this->projectDir = rtrim((string)$param->get("kernel.project_dir"), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    }

    public function setException(?Throwable $exception = NULL): Logger
    {
        $this->exception = $exception;
        return $this;
    }

    public function setLevel(string $level): Logger
    {
        if (in_array($level, self::LEVELS, TRUE) === TRUE) {
            $this->level = $level;
        }
        return $this;
    }

    public function setIsCron(bool $isCron): Logger
    {
        $this->isCron = $isCron;
        return $this;
    }

    /**
     * Log the Exception with its trace, or the current trace when there is no Exception
     */
    public function addErrorExceptionOrTrace(): void
    {
        $this->addLog(NULL, TRUE);
    }

    public function addLog(?string $message = NULL, bool $addBacktrace = FALSE): void
    {
        $lines = [$this->formatHeader()];
        if (empty($message) === FALSE) {
            $lines[] = "Message: " . $message;
        }
        $lines = [...$lines, ...$this->formatRequest()];
        if ($this->exception !== NULL) {
            $lines = [...$lines, ...$this->formatException($this->exception)];
        } elseif ($addBacktrace === TRUE) {
            $lines = [...$lines, ...$this->formatTrace(debug_backtrace())];
        }
        $this->write($lines);
    }

    /**
     * Info log of the current call, used to keep track of every request sent to the API
     */
    public function writeInfoFromDebugBacktrace(): void
    {
        $this->write([$this->formatHeader(), ...$this->formatRequest(), ...$this->formatTrace(debug_backtrace())]);
    }

    private function write(array $lines): void
    {
        $message = implode("\n", $lines) . "\n\n";
        if ($this->isSendToTelegram === TRUE && $this->sendToTelegram($message) === FALSE) {
            $message = rtrim($message) . "\n(Telegram send failed)\n\n";
        }
        $filePath = $this->getFilePath();
        if ($this->createFileIfNotExist($filePath) === TRUE && filesize($filePath) / 1000000 < self::LIMIT_LOG_FILE_IN_MO) {
            if (file_put_contents($filePath, $message, FILE_APPEND | LOCK_EX) === FALSE && $this->isSendToTelegram === TRUE) {
                $this->telegramService->sendMessage("[yu-gi-oh-api] CAN'T WRITE LOG FILE " . $filePath . "\n" . $message);
            }
        }
        $this->reset();
    }

    /**
     * Only error and warning in production
     */
    private function sendToTelegram(string $message): bool
    {
        if (in_array($this->level, self::TELEGRAM_LEVELS, TRUE) === FALSE || $this->param->get("APP_ENV") !== "prod") {
            return TRUE;
        }
        return $this->telegramService->sendMessage("[yu-gi-oh-api] " . $message);
    }

    /**
     * The service is shared, without reset the level or exception would leak into the next log
     */
    private function reset(): void
    {
        $this->exception = NULL;
        $this->level = self::ERROR;
        $this->isCron = FALSE;
    }

    private function getFilePath(): string
    {
        $fileName = sprintf("%s%s_%s.txt", date("Y-m-d"), $this->isCron === TRUE ? "_cron" : "", $this->level);
        return $this->param->get("LOG_DIR") . DIRECTORY_SEPARATOR . $fileName;
    }

    private function createFileIfNotExist(string $filePath): bool
    {
        try {
            if ($this->filesystem->exists($filePath) === FALSE) {
                $this->filesystem->dumpFile($filePath, "");
            }
        } catch (Throwable) {
            return FALSE;
        }
        return TRUE;
    }

    private function formatHeader(): string
    {
        return sprintf("[%s] %s%s", date("Y-m-d H:i:s"), strtoupper($this->level), $this->isCron === TRUE ? " CRON" : "");
    }

    /**
     * @return string[]
     */
    private function formatRequest(): array
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === NULL) {
            return [];
        }
        return [sprintf(
            "Request: %s %s from %s, params: %s",
            $request->getMethod(),
            $request->getRequestUri(),
            $request->getClientIp(),
            $this->varDumpService->array($this->varDumpService->getRequestParameters($request))
        )];
    }

    /**
     * @return string[]
     */
    private function formatException(Throwable $exception): array
    {
        $lines = [];
        $prefix = "Exception";
        $current = $exception;
        while ($current !== NULL) {
            $lines[] = sprintf(
                "%s: %s \"%s\" (code %s) at %s:%d",
                $prefix,
                get_class($current),
                $current->getMessage(),
                $current->getCode(),
                $this->relativePath($current->getFile()),
                $current->getLine()
            );
            $prefix = "Caused by";
            $current = $current->getPrevious();
        }
        if (in_array(get_class($exception), self::TRACE_BYPASS_EXCEPTIONS, TRUE) === TRUE) {
            return $lines;
        }
        return [...$lines, ...$this->formatTrace($exception->getTrace())];
    }

    /**
     * Only the frames of our code with their named arguments, vendor frames are counted
     * @return string[]
     */
    private function formatTrace(array $trace): array
    {
        $lines = ["Trace:"];
        $nbVendorFrame = 0;
        foreach ($trace as $frame) {
            $class = $frame["class"] ?? NULL;
            if ($class === self::class || str_starts_with((string)$class, "App\\") === FALSE) {
                $nbVendorFrame += ($class === self::class) ? 0 : 1;
                continue;
            }
            $location = isset($frame["file"]) ? sprintf("%s:%d", $this->relativePath($frame["file"]), $frame["line"] ?? 0) : "internal";
            $lines[] = sprintf(
                "  %s %s%s%s(%s)",
                $location,
                $class,
                $frame["type"] ?? "",
                $frame["function"],
                $this->formatArguments($frame)
            );
        }
        if ($nbVendorFrame > 0) {
            $lines[] = sprintf("  (+%d vendor frames)", $nbVendorFrame);
        }
        return count($lines) > 1 ? $lines : [];
    }

    private function formatArguments(array $frame): string
    {
        $args = $frame["args"] ?? [];
        if (empty($args) === TRUE) {
            return "";
        }
        $parameterNames = $this->getParameterNames($frame);
        $formattedArgs = [];
        foreach ($args as $index => $arg) {
            $name = $parameterNames[$index] ?? "#" . $index;
            $value = $this->varDumpService->isSensitiveKey($name) ? '"***"' : $this->varDumpService->varDump($arg);
            $formattedArgs[] = sprintf("%s: %s", $name, $value);
        }
        return implode(", ", $formattedArgs);
    }

    /**
     * @return string[]
     */
    private function getParameterNames(array $frame): array
    {
        try {
            $reflection = isset($frame["class"])
                ? new ReflectionMethod($frame["class"], $frame["function"])
                : new ReflectionFunction($frame["function"]);
        } catch (Throwable) {
            return [];
        }
        return array_map(fn($parameter) => $parameter->getName(), $reflection->getParameters());
    }

    private function relativePath(string $path): string
    {
        return str_starts_with($path, $this->projectDir) ? substr($path, strlen($this->projectDir)) : $path;
    }
}
