<?php

namespace Tests\Feature;

use App\Models\Pratica;
use App\Models\PraticheStato;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PraticaStatoSincronizzatoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_stato_pratica_e_pratica_stato_id_restano_congruenti_anche_con_stato_nuovo(): void
    {
        $pratica = Pratica::create(['codice_pratica' => 'QTTEST1', 'stato_pratica' => 'STATO NUOVO TEST', 'upload_at' => now()]);

        $this->assertSame('STATO NUOVO TEST', $pratica->fresh()->stato_pratica);
        $this->assertSame(PraticheStato::where('codice', 'STATO NUOVO TEST')->value('id'), $pratica->fresh()->pratica_stato_id);

        $pratica->update(['stato_pratica' => 'RINUNCIA CLIENTE']);

        $this->assertSame('RINUNCIA CLIENTE', $pratica->fresh()->stato_pratica);

        if (Schema::hasColumn('pratiches', 'stato_pratica')) {
            $this->assertSame('RINUNCIA CLIENTE', DB::table('pratiches')->where('id', $pratica->id)->value('stato_pratica'));
        }
    }
}
