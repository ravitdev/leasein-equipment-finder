<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 50)->unique();
            $table->string('tipo', 80);
            $table->string('cliente', 150)->nullable();
            $table->string('estado', 50);
            $table->date('fecha_entrega')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipos');
    }
};
