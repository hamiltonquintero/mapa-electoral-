<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'cedula')) {
                    $table->string('cedula', 25)->nullable()->unique();
                }
                if (!Schema::hasColumn('users', 'telefono')) {
                    $table->string('telefono', 30)->nullable();
                }
                if (!Schema::hasColumn('users', 'municipio')) {
                    $table->string('municipio', 80)->nullable();
                }
                if (!Schema::hasColumn('users', 'comuna')) {
                    $table->string('comuna', 120)->nullable();
                }
                if (!Schema::hasColumn('users', 'dependencia')) {
                    $table->string('dependencia', 120)->nullable();
                }
                if (!Schema::hasColumn('users', 'meta_referidos')) {
                    $table->integer('meta_referidos')->default(15);
                }
            });
        }

        // Asegurar que el rol 'Referidor' exista automáticamente en Spatie (sin requerir RUN_SEEDERS=true)
        if (Schema::hasTable('roles')) {
            $exists = DB::table('roles')->where('name', 'Referidor')->exists();
            if (!$exists) {
                DB::table('roles')->insert([
                    'name' => 'Referidor',
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach (['cedula', 'telefono', 'municipio', 'comuna', 'dependencia', 'meta_referidos'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
