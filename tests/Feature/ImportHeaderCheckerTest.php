<?php

namespace Tests\Feature;

use App\Exceptions\InvalidImportFormatException;
use App\Services\ImportHeaderChecker;
use Tests\TestCase;

class ImportHeaderCheckerTest extends TestCase
{
    public function test_accetta_intestazioni_attese_anche_con_punteggiatura_diversa(): void
    {
        $headers = ['Nr.', 'Nr. cliente', 'Ragione Sociale', 'Importo', 'Importo IVA inclusa', 'Data di registrazione', 'Data scadenza', 'Extra'];

        ImportHeaderChecker::assert($headers, ImportHeaderChecker::SALES_INVOICE, 'le fatture di vendita');
        ImportHeaderChecker::assert(array_map(fn ($h) => str_replace(' ', '_', $h), $headers), ImportHeaderChecker::SALES_INVOICE, 'le fatture di vendita');

        $this->addToAssertionCount(1);
    }

    public function test_registro_vendite_senza_importi_viene_rifiutato_con_elenco_colonne_mancanti(): void
    {
        $headers = ['Tipo di documento', 'Nr. documento', 'Data Registrazione Documento', 'Nome cliente', 'Stato'];

        try {
            ImportHeaderChecker::assert($headers, ImportHeaderChecker::SALES_INVOICE, 'le fatture di vendita');
            $this->fail('Doveva sollevare InvalidImportFormatException');
        } catch (InvalidImportFormatException $e) {
            $this->assertContains('Ragione Sociale', $e->missingColumns);
            $this->assertContains('Importo', $e->missingColumns);
            $this->assertStringContainsString('le fatture di vendita', $e->getMessage());
        }
    }

    public function test_fatture_acquisto_richiedono_le_proprie_colonne(): void
    {
        $this->expectException(InvalidImportFormatException::class);

        ImportHeaderChecker::assert(['Nr.', 'Importo'], ImportHeaderChecker::PURCHASE_INVOICE, 'le fatture di acquisto');
    }
}
