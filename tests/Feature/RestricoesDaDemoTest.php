<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RestricoesDaDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.demo' => true]);
        DB::statement('TRUNCATE communities, section_title, urgency, incident_type RESTART IDENTITY CASCADE');
        $this->seed(DatabaseSeeder::class);
    }

    private function conta(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_bloqueia_cadastro(): void
    {
        $total = User::count();

        $this->post('/register-user', [
            'first_name' => 'Visitante', 'surname' => 'Teste', 'email' => 'v@example.com',
            'password' => 'senha-segura-1', 'password_confirmation' => 'senha-segura-1',
            'invite_code' => DemoSeeder::INVITE_CODE, 'terms' => true,
        ])->assertSessionHas('error');

        $this->assertSame($total, User::count());
    }

    public function test_bloqueia_upload(): void
    {
        Storage::fake('media');

        $this->actingAs($this->conta(DemoSeeder::EMAIL_MORADOR))
            ->post('/publication/create-post', ['image' => UploadedFile::fake()->image('x.jpg')])
            ->assertSessionHas('error');

        $this->assertEmpty(Storage::disk('media')->allFiles());
    }

    public function test_protege_as_contas_de_entrada(): void
    {
        $morador = $this->conta(DemoSeeder::EMAIL_MORADOR);
        $sindico = $this->conta(DemoSeeder::EMAIL_SINDICO);

        $this->actingAs($sindico)->post("/ban-user/{$morador->id}")->assertSessionHas('error');

        $this->assertTrue($morador->fresh()->active);
    }
}
