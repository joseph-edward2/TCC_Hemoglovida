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
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hemocentro_id')->constrained()->cascadeOnDelete();
            $table->string('tipo');
            $table->dateTime('data_hora');
            $table->string('local');
            $table->text('descricao')->nullable();
            $table->timestamps();

            $table->index(['hemocentro_id', 'data_hora']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};
