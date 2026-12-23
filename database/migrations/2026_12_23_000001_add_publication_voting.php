<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->string('status', 20)->default('em_votacao')->index();
            $table->timestamp('voting_started_at')->nullable();
            $table->timestamp('approved_at')->nullable();
        });

        // Avisos que já existiam continuam no quadro.
        DB::table('publications')->update(['status' => 'aprovado', 'approved_at' => DB::raw('created_at')]);

        Schema::create('publication_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained('publications')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['publication_id', 'user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_seen_at')->nullable();
        });

        // Sem histórico de acesso: quem já tinha conta começa como ativo.
        DB::table('users')->update(['last_seen_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('last_seen_at'));
        Schema::dropIfExists('publication_approvals');
        Schema::table('publications', fn (Blueprint $table) => $table->dropColumn(['status', 'voting_started_at', 'approved_at']));
    }
};
