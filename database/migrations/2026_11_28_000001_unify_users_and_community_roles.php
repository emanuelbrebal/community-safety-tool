<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Um só modelo de usuário, com papel por comunidade (community_user).
 *
 * - cria community_user (user_id, community_id, role morador|admin);
 * - migra cada linha de `admin` para `users` + vínculo role=admin (se já houver
 *   usuário com o mesmo e-mail ou CPF, reaproveita);
 * - cria o vínculo role=morador a partir de addresses.community_id;
 * - publications.user_id (string sem FK) vira bigint com FK;
 * - comments.user_id é criado (a partir de users_comments) com FK;
 * - remove users_publications, users_comments e admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->enum('role', ['morador', 'admin'])->default('morador');
            $table->timestamps();

            $table->unique(['user_id', 'community_id']);
        });

        // Administradores não têm gênero nem data de nascimento.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('gender_id')->nullable()->change();
            $table->date('born_date')->nullable()->change();
        });

        $now = now();

        foreach (DB::table('admin')->orderBy('id')->get() as $admin) {
            $userId = DB::table('users')->where('email', $admin->email)->value('id')
                ?? DB::table('users')->where('cpf', $admin->cpf)->value('id')
                ?? DB::table('users')->insertGetId([
                    'first_name' => $admin->first_name,
                    'surname' => $admin->surname,
                    'cpf' => $admin->cpf,
                    'gender_id' => null,
                    'email' => $admin->email,
                    'mobile_number' => $admin->mobile_number,
                    'born_date' => null,
                    'profile_picture' => $admin->profile_picture,
                    'password' => $admin->password,
                    'active' => $admin->active,
                    'created_at' => $admin->created_at ?? $now,
                    'updated_at' => $admin->updated_at ?? $now,
                ]);

            DB::table('community_user')->updateOrInsert(
                ['user_id' => $userId, 'community_id' => $admin->community_id],
                ['role' => 'admin', 'created_at' => $now, 'updated_at' => $now]
            );
        }

        foreach (DB::table('addresses')->orderBy('id')->get() as $address) {
            $exists = DB::table('community_user')
                ->where('user_id', $address->user_id)
                ->where('community_id', $address->community_id)
                ->exists();

            if (! $exists) {
                DB::table('community_user')->insert([
                    'user_id' => $address->user_id,
                    'community_id' => $address->community_id,
                    'role' => 'morador',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // publications.user_id: string -> foreignId.
        $orphans = DB::table('publications')
            ->whereNotIn(DB::raw('CAST(user_id AS BIGINT)'), DB::table('users')->select('id'))
            ->count();

        if ($orphans > 0) {
            throw new RuntimeException("Existem {$orphans} publicações cujo user_id não corresponde a nenhum usuário; corrija os dados antes de migrar.");
        }

        Schema::table('publications', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id_new')->nullable();
        });
        DB::statement('UPDATE publications SET user_id_new = CAST(user_id AS BIGINT)');
        Schema::table('publications', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });
        Schema::table('publications', function (Blueprint $table) {
            $table->renameColumn('user_id_new', 'user_id');
        });
        Schema::table('publications', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users');
        });

        // comments.user_id a partir de users_comments.
        Schema::table('comments', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable();
        });
        foreach (DB::table('users_comments')->get() as $link) {
            DB::table('comments')->where('id', $link->comment_id)->update(['user_id' => $link->user_id]);
        }
        $semAutor = DB::table('comments')->whereNull('user_id')->count();
        if ($semAutor > 0) {
            throw new RuntimeException("Existem {$semAutor} comentários sem autor em users_comments; corrija os dados antes de migrar.");
        }
        Schema::table('comments', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::drop('users_publications');
        Schema::drop('users_comments');
        Schema::drop('admin');
    }

    public function down(): void
    {
        Schema::create('admin', function (Blueprint $table) {
            $table->id();
            $table->string('cpf')->unique();
            $table->string('first_name');
            $table->string('surname');
            $table->string('email')->unique();
            $table->string('mobile_number');
            $table->string('password');

            $table->unsignedTinyInteger('community_id');
            $table->foreign('community_id')->references('id')->on('communities');

            $table->string('profile_picture')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('users_publications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->unsignedBigInteger('publication_id');
            $table->foreign('publication_id')->references('id')->on('publications');
            $table->timestamps();
        });

        Schema::create('users_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->unsignedBigInteger('comment_id');
            $table->foreign('comment_id')->references('id')->on('comments');
            $table->timestamps();
        });

        $now = now();

        foreach (DB::table('community_user')->where('role', 'admin')->get() as $link) {
            $user = DB::table('users')->find($link->user_id);

            DB::table('admin')->insert([
                'cpf' => $user->cpf,
                'first_name' => $user->first_name,
                'surname' => $user->surname,
                'email' => $user->email,
                'mobile_number' => $user->mobile_number,
                'password' => $user->password,
                'community_id' => $link->community_id,
                'profile_picture' => $user->profile_picture,
                'active' => $user->active,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Usuários que só existiam como admin (sem papel de morador, endereço ou publicações) saem de users.
        DB::table('community_user')->where('role', 'admin')->delete();

        $somenteAdmin = DB::table('users')
            ->whereIn('email', DB::table('admin')->select('email'))
            ->whereNotIn('id', DB::table('community_user')->select('user_id'))
            ->whereNotIn('id', DB::table('addresses')->select('user_id'))
            ->whereNotIn('id', DB::table('publications')->select('user_id'))
            ->whereNotIn('id', DB::table('comments')->select('user_id'))
            ->pluck('id');
        DB::table('users')->whereIn('id', $somenteAdmin)->delete();

        foreach (DB::table('publications')->select('id', 'user_id')->get() as $publication) {
            DB::table('users_publications')->insert([
                'user_id' => $publication->user_id,
                'publication_id' => $publication->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (DB::table('comments')->select('id', 'user_id')->get() as $comment) {
            DB::table('users_comments')->insert([
                'user_id' => $comment->user_id,
                'comment_id' => $comment->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('publications', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
        Schema::table('publications', function (Blueprint $table) {
            $table->string('user_id')->nullable(false)->change();
        });

        Schema::drop('community_user');

        if (! DB::table('users')->whereNull('gender_id')->orWhereNull('born_date')->exists()) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('gender_id')->nullable(false)->change();
                $table->date('born_date')->nullable(false)->change();
            });
        }
    }
};
