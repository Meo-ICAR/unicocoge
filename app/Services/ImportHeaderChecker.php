<?php

namespace App\Services;

use App\Exceptions\InvalidImportFormatException;
use Illuminate\Support\Facades\Log;

class ImportHeaderChecker
{
    /**
     * Intestazioni obbligatorie del file Excel delle fatture di vendita (anche note di credito).
     *
     * @var array<int, string>
     */
    public const SALES_INVOICE = [
        'Nr.', 'Nr. cliente', 'Ragione Sociale', 'Importo', 'Importo IVA inclusa',
        'Data di registrazione', 'Data scadenza',
    ];

    /**
     * Intestazioni obbligatorie del file Excel delle fatture di acquisto.
     *
     * @var array<int, string>
     */
    public const PURCHASE_INVOICE = [
        'Nr.', 'Nr. fatt. fornitore', 'Nr. fornitore', 'Fornitore', 'Importo', 'Importo IVA inclusa',
        'Data di registrazione', 'Data documento', 'Data scadenza',
    ];

    /**
     * Verifica che la riga di intestazione contenga tutte le colonne richieste.
     *
     * @param  array<int, mixed>  $headers
     * @param  array<int, string>  $required
     *
     * @throws InvalidImportFormatException
     */
    public static function assert(array $headers, array $required, string $documentLabel): void
    {
        $present = array_map(fn ($header): string => self::normalize((string) $header), $headers);

        $missing = array_values(array_filter(
            $required,
            fn (string $column): bool => ! in_array(self::normalize($column), $present, true)
        ));

        if ($missing !== []) {
            Log::warning('Formato Excel non valido per importazione', [
                'documento' => $documentLabel,
                'colonne_mancanti' => $missing,
            ]);

            throw new InvalidImportFormatException($documentLabel, $missing);
        }
    }

    private static function normalize(string $header): string
    {
        $header = str_replace("\u{FEFF}", '', $header);

        return strtolower(preg_replace('/[^\pL\pN]+/u', '', $header) ?? '');
    }
}
