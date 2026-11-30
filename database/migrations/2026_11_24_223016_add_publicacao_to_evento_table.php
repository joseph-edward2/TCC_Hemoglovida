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
        if (! Schema::hasTable('evento')) {
            return;
        }

        Schema::table('evento', function (Blueprint $table): void {
            if (! Schema::hasColumn('evento', 'titulo_evento')) {
                $table->string('titulo_evento')->nullable();
            }
            if (! Schema::hasColumn('evento', 'status_evento')) {
                $table->string('status_evento', 20)->default('publicado');
            }
            if (! Schema::hasColumn('evento', 'tipos_sanguineos')) {
                $table->json('tipos_sanguineos')->nullable();
            }
            if (! Schema::hasColumn('evento', 'urgencia')) {
                $table->string('urgencia', 20)->nullable();
            }
            if (! Schema::hasColumn('evento', 'publico_alvo')) {
                $table->string('publico_alvo')->nullable();
            }
            if (! Schema::hasColumn('evento', 'expiracao_evento')) {
                $table->date('expiracao_evento')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('evento')) {
            return;
        }

        Schema::table('evento', function (Blueprint $table): void {
            foreach (['titulo_evento', 'status_evento', 'tipos_sanguineos', 'urgencia', 'publico_alvo', 'expiracao_evento'] as $column) {
                if (Schema::hasColumn('evento', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
