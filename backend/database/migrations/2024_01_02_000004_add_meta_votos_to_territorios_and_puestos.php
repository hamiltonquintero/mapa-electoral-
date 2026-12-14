<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('territorios') && !Schema::hasColumn('territorios', 'meta_votos')) {
            Schema::table('territorios', function (Blueprint $table) {
                $table->integer('meta_votos')->nullable()->default(null);
            });
        }

        if (Schema::hasTable('puestos_votacion') && !Schema::hasColumn('puestos_votacion', 'meta_votos')) {
            Schema::table('puestos_votacion', function (Blueprint $table) {
                $table->integer('meta_votos')->nullable()->default(null);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('territorios') && Schema::hasColumn('territorios', 'meta_votos')) {
            Schema::table('territorios', function (Blueprint $table) {
                $table->dropColumn('meta_votos');
            });
        }

        if (Schema::hasTable('puestos_votacion') && Schema::hasColumn('puestos_votacion', 'meta_votos')) {
            Schema::table('puestos_votacion', function (Blueprint $table) {
                $table->dropColumn('meta_votos');
            });
        }
    }
};
