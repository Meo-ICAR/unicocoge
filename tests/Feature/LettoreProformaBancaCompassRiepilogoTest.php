<?php

namespace Tests\Feature;

use App\Services\ProformaBanca\LettoreProformaBanca;
use Tests\TestCase;

class LettoreProformaBancaCompassRiepilogoTest extends TestCase
{
    public function test_riepilogo_compass_con_nominativo_in_colonna_senza_intestazione(): void
    {
        $csv = "DAL;AL;Compensi;Recuperi;Importo Totale;Ritenuta;Totale Fattura;Id Documento;\n"
            ."01/11/2026;30/11/2026;41.83;0;41.83;1,92;39,91;1938953;COSMI ANNA MARIA\n";

        $righe = (new LettoreProformaBanca)->leggi($csv, 'COMPASS.csv', 'text/csv');

        $this->assertCount(1, $righe);
        $this->assertSame(41.83, $righe[0]->importo);
        $this->assertSame('COSMI', $righe[0]->cognome);
        $this->assertSame('ANNA MARIA', $righe[0]->nome);
    }
}
