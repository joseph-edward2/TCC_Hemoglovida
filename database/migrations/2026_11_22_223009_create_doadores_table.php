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
        Schema::create('doadores', function (Blueprint $table): void {
            $table->id();
            $table->string('cpf_doador', 11)->unique();
            $table->string('nome_doador', 150);
            $table->string('email_doador', 150)->unique();
            $table->string('senha_doador', 255);
            $table->string('fone_doador', 20)->unique();
            $table->string('tipo_sanguineo', 3)->nullable();
            $table->char('sexo_doador', 1);
            $table->date('data_nasc_doador');
            $table->string('endereco_doador', 255)->nullable();
            $table->string('foto_path')->nullable();
            $table->json('preferencias')->nullable();
            $table->timestamp('senha_alterada_em')->nullable();
            $table->timestamp('termos_aceitos_em');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('doadores');
    }
};
