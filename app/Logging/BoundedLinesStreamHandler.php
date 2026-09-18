<?php

declare(strict_types=1);

namespace App\Logging;

use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\LogRecord;

class BoundedLinesStreamHandler extends StreamHandler
{
    protected int $maxLines;

    protected int $writeCount = 0;

    protected int $checkFrequency = 10;

    /**
     * @param  resource|string  $stream
     */
    public function __construct(
        $stream,
        int|string|Level $level = Level::Debug,
        bool $bubble = true,
        ?int $filePermission = null,
        bool $useLocking = false,
        int $maxLines = 2000
    ) {
        parent::__construct($stream, $level, $bubble, $filePermission, $useLocking);
        $this->maxLines = $maxLines;
    }

    protected function write(LogRecord $record): void
    {
        parent::write($record);

        $this->writeCount++;
        if ($this->writeCount % $this->checkFrequency === 0) {
            $this->trimLogFile();
        }
    }

    public function close(): void
    {
        $this->trimLogFile();
        parent::close();
    }

    public function trimLogFile(): void
    {
        if (! is_string($this->url) || ! file_exists($this->url)) {
            return;
        }

        static::trimFileToMaxLines($this->url, $this->maxLines);
    }

    /**
     * Trim a log file to retain only the most recent N lines, deleting extra lines from the beginning.
     */
    public static function trimFileToMaxLines(string $filePath, int $maxLines = 2000): bool
    {
        if (! file_exists($filePath) || ! is_readable($filePath) || ! is_writable($filePath)) {
            return false;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            return false;
        }

        $total = count($lines);
        if ($total > $maxLines) {
            $trimmed = array_slice($lines, -$maxLines);
            file_put_contents($filePath, implode("\n", $trimmed)."\n", LOCK_EX);

            return true;
        }

        return false;
    }
}
