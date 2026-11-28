<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Cadastro enxuto (minimização de dados, LGPD): o usuário passa a ter nome,
 * e-mail, senha, aceite dos termos e vínculo por convite da comunidade.
 *
 * - communities.invite_code (único, gerado para as comunidades existentes);
 * - users: remove cpf, gender_id e born_date; mobile_number vira opcional;
 *   adiciona terms_accepted_at;
 * - remove a tabela genders (sem uso restante).
 *
 * ATENÇÃO: os dados de cpf, gender_id e born_date são descartados. O down()
 * recria as colunas vazias (e genders vazia), mas não recupera os dados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->string('invite_code', 32)->nullable()->unique();
        });

        foreach (DB::table('communities')->whereNull('invite_code')->pluck('id') as $id) {
            DB::table('communities')->where('id', $id)->update(['invite_code' => strtoupper(Str::random(8))]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['gender_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['cpf']);
            $table->dropColumn(['cpf', 'gender_id', 'born_date']);
            $table->string('mobile_number')->nullable()->change();
            $table->timestamp('terms_accepted_at')->nullable();
        });

        Schema::drop('genders');
    }

    public function down(): void
    {
        Schema::create('genders', function (Blueprint $table) {
            $table->id();
            $table->string('gender');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('terms_accepted_at');
            $table->string('cpf')->nullable()->unique();
            $table->unsignedBigInteger('gender_id')->nullable();
            $table->foreign('gender_id')->references('id')->on('genders');
            $table->date('born_date')->nullable();
        });

        // Os CPFs originais não são recuperáveis; um valor único mantém a coluna válida.
        DB::table('users')->update(['cpf' => DB::raw("'removido-' || id")]);

        DB::table('users')->whereNull('mobile_number')->update(['mobile_number' => '']);
        Schema::table('users', function (Blueprint $table) {
            $table->string('mobile_number')->nullable(false)->change();
        });

        Schema::table('communities', function (Blueprint $table) {
            $table->dropUnique(['invite_code']);
            $table->dropColumn('invite_code');
        });
    }
};
