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
        Schema::create('notificacoes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doador_id')->constrained('doadores')->cascadeOnDelete();
            $table->string('tipo', 50)->index();
            $table->string('titulo', 150);
            $table->text('mensagem')->nullable();
            $table->json('dados')->nullable();
            $table->timestamp('lida_em')->nullable();
            $table->timestamps();
            $table->index(['doador_id', 'tipo', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notificacoes');
    }
};
