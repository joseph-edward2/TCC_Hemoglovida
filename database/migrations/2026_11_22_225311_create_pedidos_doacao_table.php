<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos_doacao', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doador_id')->constrained('doadores')->cascadeOnDelete();
            $table->string('tipo_sanguineo', 3);
            $table->string('urgencia', 20);
            $table->string('status', 20)->default('aberto');
            $table->string('cidade', 120)->nullable();
            $table->char('uf', 2)->nullable();
            $table->string('descricao', 500)->nullable();
            $table->timestamps();

            $table->index(['doador_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos_doacao');
    }
};
