<?php

namespace App\Service;

use DateTimeInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use UnitEnum;

final class VarDump
{
    private const MAX_STRING_LENGTH = 300;
    private const MAX_ARRAY_ITEM = 20;
    private const MAX_DEPTH = 3;
    private const MASK = '"***"';

    public function isSensitiveKey(string $key): bool
    {
        return preg_match('/pass(word)?|secret/i', $key) === 1;
    }

    /**
     * One line representation of any value, long string and big array are shortened
     */
    public function varDump(mixed $value, int $depth = 0): string
    {
        return match (TRUE) {
            $value === NULL => "null",
            is_bool($value) => $value ? "true" : "false",
            is_int($value), is_float($value) => (string)$value,
            is_string($value) => $this->string($value),
            is_array($value) => $this->array($value, $depth),
            is_object($value) => $this->object($value, $depth),
            default => get_debug_type($value),
        };
    }

    public function string(string $value): string
    {
        $length = mb_strlen($value);
        if ($length > self::MAX_STRING_LENGTH) {
            $value = sprintf("%s...(+%d chars)", mb_substr($value, 0, self::MAX_STRING_LENGTH), $length - self::MAX_STRING_LENGTH);
        }
        return '"' . str_replace(["\n", "\r"], ['\n', ''], $value) . '"';
    }

    public function array(array $value, int $depth = 0): string
    {
        if (empty($value) === TRUE) {
            return "[]";
        }
        if ($depth >= self::MAX_DEPTH) {
            return sprintf("[...%d items]", count($value));
        }
        $isList = array_is_list($value);
        $items = [];
        foreach (array_slice($value, 0, self::MAX_ARRAY_ITEM, TRUE) as $key => $item) {
            $itemDump = is_string($key) && $this->isSensitiveKey($key) ? self::MASK : $this->varDump($item, $depth + 1);
            $items[] = $isList === TRUE ? $itemDump : sprintf("%s: %s", $key, $itemDump);
        }
        if (count($value) > self::MAX_ARRAY_ITEM) {
            $items[] = sprintf("...+%d items", count($value) - self::MAX_ARRAY_ITEM);
        }
        return "[" . implode(", ", $items) . "]";
    }

    public function object(object $value, int $depth = 0): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format("Y-m-d H:i:s");
        }
        if ($value instanceof UnitEnum) {
            return get_class($value) . "::" . $value->name;
        }
        if ($value instanceof Request) {
            return sprintf(
                "Request(%s %s, %s)",
                $value->getMethod(),
                $value->getRequestUri(),
                $this->array($this->getRequestParameters($value), $depth + 1)
            );
        }
        if ($value instanceof UploadedFile) {
            return "UploadedFile" . $this->array($this->parseInfoFromUploadedFile($value), $depth + 1);
        }
        if (method_exists($value, "getId") === TRUE) {
            return sprintf("%s#%s", get_class($value), $value->getId() ?? "new");
        }
        return get_class($value);
    }

    public function parseInfoFromUploadedFile(UploadedFile $file): array
    {
        $filePathName = $file->getPathname();
        return [
            "name" => $file->getClientOriginalName(),
            "size" => file_exists($filePathName) === TRUE ? $file->getSize() : "file_not_found",
            "type" => $file->getClientMimeType(),
            "error" => $file->getError(),
        ];
    }

    /**
     * All parameters from Request, include file and JWT to blame
     */
    public function getRequestParameters(Request $request): array
    {
        $parameters = [...$request->query->all(), ...$request->request->all()];
        foreach ($request->files->all() as $fieldName => $files) {
            foreach (is_array($files) ? $files : [$files] as $file) {
                if ($file instanceof UploadedFile) {
                    $parameters[$fieldName][] = $this->parseInfoFromUploadedFile($file);
                }
            }
        }
        $authorization = $request->headers->get("Authorization");
        if ($authorization !== NULL) {
            $parameters["JWT"] = str_replace("Bearer ", "", $authorization);
        }
        return $parameters;
    }
}
