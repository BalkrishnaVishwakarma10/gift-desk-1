<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

final class OrderImportValidationException extends Exception
{
    /**
     * @param  array<int, array{row: int, order_number: ?string, errors: list<string>}>  $rowErrors
     */
    public function __construct(
        private readonly array $rowErrors,
        string $message = ''
    ) {
        $count = count($this->rowErrors);
        $finalMessage = $message !== '' ? $message : "Import cancelled: {$count} row(s) contain validation errors.";
        parent::__construct($finalMessage);
    }

    /**
     * @return array<int, array{row: int, order_number: ?string, errors: list<string>}>
     */
    public function getRowErrors(): array
    {
        return $this->rowErrors;
    }

    public function getErrorCount(): int
    {
        return count($this->rowErrors);
    }
}
