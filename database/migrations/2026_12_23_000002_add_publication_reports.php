<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained('publications')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['publication_id', 'user_id']);
        });

        // Quem é "morador ativo" na conta das denúncias.
        if (! Schema::hasColumn('users', 'last_seen_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->timestamp('last_seen_at')->nullable());
        }

        // Sem histórico de acesso: quem já tinha conta começa como ativo.
        DB::table('users')->whereNull('last_seen_at')->update(['last_seen_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_reports');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('last_seen_at'));
    }
};
