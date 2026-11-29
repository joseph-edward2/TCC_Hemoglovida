<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('agendamentos', function (Blueprint $table) {
            $table->id();
            $table->string('cpf_doador', 11);
            $table->foreignId('hemocentro_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evento_id')->constrained()->cascadeOnDelete();
            $table->dateTime('data_hora_agendamento');
            $table->dateTime('data_hora_coleta')->nullable();
            $table->string('status', 30)->default('agendado');
            $table->string('status_bolsa_doacao', 30)->nullable();
            $table->unsignedSmallInteger('volume_ml_doacao')->nullable();
            $table->timestamps();

            $table->index(['cpf_doador', 'data_hora_agendamento']);
            $table->index(['hemocentro_id', 'data_hora_agendamento', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agendamentos');
    }
};
