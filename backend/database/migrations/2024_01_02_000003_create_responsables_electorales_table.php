<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('responsables_electorales', function (Blueprint $table) {
            $table->id();
            $table->string('nivel', 20)->index(); // municipio | comuna | puesto | mesa
            $table->string('municipio', 80)->index();
            $table->foreignId('territorio_id')->nullable()->constrained('territorios')->nullOnDelete();
            $table->string('comuna', 120)->nullable()->index();
            $table->foreignId('puesto_id')->nullable()->constrained('puestos_votacion')->nullOnDelete();
            $table->unsignedInteger('mesa')->nullable();

            $table->string('nombre', 150);
            $table->string('cedula', 30)->nullable();
            $table->string('telefono', 40);
            $table->string('correo', 120)->nullable();
            $table->string('cargo', 100)->nullable();
            $table->unsignedInteger('meta_votos')->default(0);
            $table->string('estado', 30)->default('activo'); // activo | pendiente | reemplazo
            $table->text('notas')->nullable();

            $table->foreignId('campana_id')->nullable()->constrained('campanas')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('responsables_electorales');
    }
};

