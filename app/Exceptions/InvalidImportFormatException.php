<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Il file Excel da importare non ha le colonne attese.
 */
class InvalidImportFormatException extends RuntimeException
{
    /**
     * @param  array<int, string>  $missingColumns
     */
    public function __construct(public readonly string $documentLabel, public readonly array $missingColumns)
    {
        parent::__construct(
            "Il file non è nel formato atteso per {$documentLabel}. Colonne mancanti: ".implode(', ', $missingColumns).'.'
        );
    }
}
