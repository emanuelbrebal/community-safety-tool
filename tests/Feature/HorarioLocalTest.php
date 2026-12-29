<?php

namespace Tests\Feature;

use App\Http\Requests\StorePublicationRequest;
use App\Models\Publication;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class HorarioLocalTest extends TestCase
{
    use RefreshDatabase;

    // 22h30 do dia 10 em Maceió já é dia 11 em UTC.
    private const NOITE = '2026-03-11 01:30:00';

    public function test_aviso_da_demonstracao_mostra_a_hora_local(): void
    {
        DB::statement('ALTER SEQUENCE urgency_id_seq RESTART WITH 1');
        Carbon::setTestNow(self::NOITE);

        $this->seed(DemoSeeder::class);

        $primeiro = Publication::where('title', 'Portão da garagem não está fechando')->firstOrFail();
        $this->assertSame('2026-03-10', Carbon::parse($primeiro->incident_date)->toDateString());
        $this->assertSame('22:30:00', $primeiro->incident_time);
        $this->assertTrue($primeiro->created_at->equalTo(Carbon::parse(self::NOITE)));
    }

    public function test_data_futura_segue_o_dia_local(): void
    {
        Carbon::setTestNow(self::NOITE);

        $this->assertFalse($this->dataRecusada('2026-03-10'));
        $this->assertTrue($this->dataRecusada('2026-03-11'));
    }

    private function dataRecusada(string $data): bool
    {
        $regra = (new StorePublicationRequest)->rules()['incident_date'];

        return Validator::make(['incident_date' => $data], ['incident_date' => $regra])->fails();
    }
}
