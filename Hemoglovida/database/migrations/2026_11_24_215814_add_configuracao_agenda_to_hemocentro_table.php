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
        if (! Schema::hasTable('hemocentro')) {
            return;
        }

        Schema::table('hemocentro', function (Blueprint $table): void {
            if (! Schema::hasColumn('hemocentro', 'configuracao_agenda')) {
                $table->json('configuracao_agenda')->nullable();
            }
            if (! Schema::hasColumn('hemocentro', 'versao_agenda')) {
                $table->unsignedInteger('versao_agenda')->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('hemocentro')) {
            return;
        }

        Schema::table('hemocentro', function (Blueprint $table): void {
            foreach (['configuracao_agenda', 'versao_agenda'] as $column) {
                if (Schema::hasColumn('hemocentro', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
