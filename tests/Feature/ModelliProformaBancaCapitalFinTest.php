<?php

namespace Tests\Feature;

use App\Services\ProformaBanca\ModelliProformaBanca;
use Tests\TestCase;

class ModelliProformaBancaCapitalFinTest extends TestCase
{
    public function test_righe_capital_fin_con_importo_senza_simbolo_euro(): void
    {
        $testo = "Spett.le\nCAP.ITAL.FIN. SPA\nProvvigioni per pratiche liquidate: Novembre 2026\n"
            ."5063241\tANGRISANO ANNA\t7.980,00      \n"
            ."5068195\tDI GIOVANNI TERES\t767,88   \n"
            ."Totale compensi\t€ 23.801,16\n";

        $righe = (new ModelliProformaBanca)->leggiTesto($testo);

        $this->assertCount(2, $righe);
        $this->assertSame('5063241', $righe[0]->codicePratica);
        $this->assertSame(7980.0, $righe[0]->importo);
        $this->assertSame(767.88, $righe[1]->importo);
    }
}
